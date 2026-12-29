<?php
/**
 * Cloudflare D1 REST API client.
 * Supports parameterized `?` queries, multi-statement atomic batch execution,
 * cURL primary transport with TLS stream fallback, and health ping().
 * Compatible with PHP 7.4+ and PHP 8.2+.
 */

require_once __DIR__ . '/env.php';

class D1Exception extends RuntimeException
{
}

class D1Client
{
    /** @var string */
    private $accountId;
    /** @var string */
    private $apiToken;
    /** @var string */
    private $databaseId;
    /** @var string */
    private $endpoint;
    /** @var int */
    private $timeout;

    public function __construct($accountId = null, $apiToken = null, $databaseId = null, $timeout = 20)
    {
        $this->accountId = trim((string) ($accountId !== null ? $accountId : CF_ACCOUNT_ID));
        $this->apiToken = trim((string) ($apiToken !== null ? $apiToken : CF_API_TOKEN));
        $this->databaseId = trim((string) ($databaseId !== null ? $databaseId : CF_D1_DATABASE_ID));
        $this->timeout = (int) $timeout;

        if ($this->accountId === '' || $this->apiToken === '' || $this->databaseId === '') {
            throw new D1Exception('Cloudflare D1 credentials are missing. Configure CF_ACCOUNT_ID/CLOUDFLARE_ACCOUNT_ID, API_TOKEN/CLOUDFLARE_API_TOKEN, and CF_D1_DATABASE_ID/CLOUDFLARE_D1_DATABASE_ID.');
        }

        $this->endpoint = sprintf(
            'https://api.cloudflare.com/client/v4/accounts/%s/d1/database/%s/query',
            rawurlencode($this->accountId),
            rawurlencode($this->databaseId)
        );
    }

    /**
     * Execute a single parameterized SQL statement.
     * Returns the first result entry with keys: results, meta, success.
     */
    public function query($sql, array $params = array())
    {
        $payload = array(
            'sql' => (string) $sql,
            'params' => $this->normalizeParams($params),
        );
        $decoded = $this->request($payload);
        if (!isset($decoded['result']) || !is_array($decoded['result']) || empty($decoded['result'][0])) {
            return array('results' => array(), 'meta' => array(), 'success' => true);
        }
        return $decoded['result'][0];
    }

    /**
     * Execute multiple SQL statements atomically via D1 REST API.
     * Accepts either:
     *   - array of SQL strings (no params)
     *   - array of ['sql' => string, 'params' => array]
     *
     * Note: D1 REST /query natively supports semicolon-separated SQL strings
     * in a single atomic request. For parameterized batches, statements are
     * executed in a single request when supported, otherwise sequentially
     * with D1's own parameterized binding.
     */
    public function batch(array $statements)
    {
        if (empty($statements)) {
            return array();
        }

        $allPlain = true;
        $sqlParts = array();
        $normalized = array();

        foreach ($statements as $stmt) {
            if (is_string($stmt)) {
                $trimmed = trim($stmt);
                if ($trimmed !== '') {
                    $sqlParts[] = rtrim($trimmed, ';');
                    $normalized[] = array('sql' => $trimmed, 'params' => array());
                }
            } elseif (is_array($stmt) && isset($stmt['sql'])) {
                $trimmed = trim((string) $stmt['sql']);
                if ($trimmed === '') {
                    continue;
                }
                $params = isset($stmt['params']) && is_array($stmt['params']) ? $this->normalizeParams($stmt['params']) : array();
                if (!empty($params)) {
                    $allPlain = false;
                }
                $sqlParts[] = rtrim($trimmed, ';');
                $normalized[] = array('sql' => $trimmed, 'params' => $params);
            }
        }

        if (empty($normalized)) {
            return array();
        }

        if ($allPlain) {
            $combinedSql = implode(";\n", $sqlParts) . ';';
            $decoded = $this->request(array('sql' => $combinedSql));
            return isset($decoded['result']) && is_array($decoded['result']) ? $decoded['result'] : array();
        }

        // D1 REST /query rejects `params` on multi-statement SQL strings.
        // Safely inline strictly typed SQLite literals via a single-pass scanner
        // so all statements execute atomically in one HTTP request.
        $compiledParts = array();
        foreach ($normalized as $item) {
            $compiledParts[] = rtrim($this->bindSqlLiterals($item['sql'], $item['params']), ';');
        }
        $combinedSql = implode(";\n", $compiledParts) . ';';
        $decoded = $this->request(array('sql' => $combinedSql));
        return isset($decoded['result']) && is_array($decoded['result']) ? $decoded['result'] : array();
    }

    /**
     * Single-pass SQLite placeholder binder used exclusively for atomic
     * multi-statement D1 REST /query batches where `params` is disallowed.
     */
    private function bindSqlLiterals($sql, array $params)
    {
        if (empty($params)) {
            return (string) $sql;
        }
        $params = array_values($params);
        $len = strlen($sql);
        $out = '';
        $idx = 0;
        $inSingle = false;
        $inDouble = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

            if ($inSingle) {
                $out .= $ch;
                if ($ch === "'") {
                    if ($next === "'") {
                        $out .= $next;
                        $i++;
                    } else {
                        $inSingle = false;
                    }
                }
                continue;
            }
            if ($inDouble) {
                $out .= $ch;
                if ($ch === '"') {
                    if ($next === '"') {
                        $out .= $next;
                        $i++;
                    } else {
                        $inDouble = false;
                    }
                }
                continue;
            }
            if ($ch === '-' && $next === '-') {
                $end = strpos($sql, "\n", $i);
                if ($end === false) {
                    $out .= substr($sql, $i);
                    break;
                }
                $out .= substr($sql, $i, $end - $i + 1);
                $i = $end;
                continue;
            }
            if ($ch === '/' && $next === '*') {
                $end = strpos($sql, '*/', $i + 2);
                if ($end === false) {
                    $out .= substr($sql, $i);
                    break;
                }
                $out .= substr($sql, $i, $end - $i + 2);
                $i = $end + 1;
                continue;
            }
            if ($ch === "'") {
                $inSingle = true;
                $out .= $ch;
                continue;
            }
            if ($ch === '"') {
                $inDouble = true;
                $out .= $ch;
                continue;
            }
            if ($ch === '?') {
                if (!array_key_exists($idx, $params)) {
                    throw new D1Exception('Parameter count mismatch in D1 batch statement.');
                }
                $out .= $this->toSqliteLiteral($params[$idx++]);
                continue;
            }
            $out .= $ch;
        }

        if ($idx !== count($params)) {
            throw new D1Exception('Too many parameters supplied to D1 batch statement.');
        }

        return $out;
    }

    private function toSqliteLiteral($value)
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value)) {
            return (string) $value;
        }
        if (is_float($value)) {
            if (!is_finite($value)) {
                throw new D1Exception('Non-finite float value cannot be bound in SQLite batch.');
            }
            $formatted = rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');
            return $formatted === '' || $formatted === '-0' ? '0' : $formatted;
        }
        $str = (string) $value;
        if (strpos($str, "\0") !== false) {
            throw new D1Exception('NUL byte is not allowed in SQLite string literal.');
        }
        return "'" . str_replace("'", "''", $str) . "'";
    }

    /**
     * Health check query against D1.
     */
    public function ping()
    {
        $res = $this->query('SELECT 1 AS ok');
        return isset($res['results'][0]['ok']) && (int) $res['results'][0]['ok'] === 1;
    }

    /**
     * Normalize PHP values to JSON-safe SQLite bind parameters.
     */
    private function normalizeParams(array $params)
    {
        $out = array();
        foreach (array_values($params) as $value) {
            if (is_bool($value)) {
                $out[] = $value ? 1 : 0;
            } elseif (is_int($value) || is_float($value) || is_null($value)) {
                $out[] = $value;
            } else {
                $out[] = (string) $value;
            }
        }
        return $out;
    }

    /**
     * Perform HTTP POST to Cloudflare D1 /query endpoint.
     */
    private function request(array $payload)
    {
        $body = json_encode($payload);
        if ($body === false) {
            throw new D1Exception('Failed to encode D1 request payload as JSON.');
        }

        $headers = array(
            'Authorization: Bearer ' . $this->apiToken,
            'Content-Type: application/json',
            'Accept: application/json',
        );

        if (function_exists('curl_init')) {
            list($status, $raw) = $this->requestCurl($body, $headers);
        } else {
            list($status, $raw) = $this->requestStream($body, $headers);
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new D1Exception('Invalid JSON response from Cloudflare D1 (HTTP ' . $status . ').');
        }

        if ($status < 200 || $status >= 300 || empty($decoded['success'])) {
            $errMsg = 'Cloudflare D1 query failed (HTTP ' . $status . ')';
            if (!empty($decoded['errors']) && is_array($decoded['errors'])) {
                $messages = array();
                foreach ($decoded['errors'] as $err) {
                    if (is_array($err) && isset($err['message'])) {
                        $messages[] = $err['message'];
                    }
                }
                if (!empty($messages)) {
                    $errMsg .= ': ' . implode('; ', $messages);
                }
            }
            // Redact token if ever echoed back
            if ($this->apiToken !== '') {
                $errMsg = str_replace($this->apiToken, '[REDACTED]', $errMsg);
            }
            throw new D1Exception($errMsg);
        }

        return $decoded;
    }

    private function requestCurl($body, array $headers)
    {
        $ch = curl_init($this->endpoint);
        if ($ch === false) {
            return $this->requestStream($body, $headers);
        }

        curl_setopt_array($ch, array(
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'AJMS-PHP-D1Client/1.0',
        ));

        $raw = curl_exec($ch);
        $curlErr = curl_error($ch);
        $curlErrno = curl_errno($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $curlErrno !== 0) {
            // Fallback to PHP TLS stream if curl fails locally (e.g. missing CA bundle path in curl)
            if (extension_loaded('openssl')) {
                return $this->requestStream($body, $headers);
            }
            throw new D1Exception('Cloudflare D1 network error: ' . $curlErr);
        }

        return array($status, $raw);
    }

    private function requestStream($body, array $headers)
    {
        $context = stream_context_create(array(
            'http' => array(
                'method' => 'POST',
                'header' => implode("\r\n", $headers) . "\r\n",
                'content' => $body,
                'timeout' => $this->timeout,
                'ignore_errors' => true,
            ),
            'ssl' => array(
                'verify_peer' => true,
                'verify_peer_name' => true,
            ),
        ));

        $raw = @file_get_contents($this->endpoint, false, $context);
        if ($raw === false) {
            throw new D1Exception('Cloudflare D1 request failed over TLS stream.');
        }

        $status = 0;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $headerLine) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $headerLine, $m)) {
                    $status = (int) $m[1];
                }
            }
        }

        return array($status, $raw);
    }
}
