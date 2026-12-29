<?php
/**
 * Cloudflare D1-backed database wrapper with lightweight mysqli-compatible result helpers.
 * Compatible with PHP 7.4+ and PHP 8.2+.
 */

require_once dirname(__DIR__) . '/includes/D1Client.php';

if (!defined('MYSQLI_ASSOC')) {
    define('MYSQLI_ASSOC', 1);
}
if (!defined('MYSQLI_NUM')) {
    define('MYSQLI_NUM', 2);
}
if (!defined('MYSQLI_BOTH')) {
    define('MYSQLI_BOTH', 3);
}

class D1Result
{
    /** @var array */
    private $rows;
    /** @var int */
    private $pointer = 0;
    /** @var int */
    public $num_rows = 0;
    /** @var int */
    public $insert_id = 0;
    /** @var int */
    public $affected_rows = 0;

    public function __construct(array $rows = array(), array $meta = array())
    {
        $this->rows = array_values($rows);
        $this->num_rows = count($this->rows);
        $this->insert_id = isset($meta['last_row_id']) ? (int) $meta['last_row_id'] : 0;
        $this->affected_rows = isset($meta['changes']) ? (int) $meta['changes'] : 0;
    }

    public function fetch_assoc()
    {
        if ($this->pointer >= $this->num_rows) {
            return null;
        }
        $row = $this->rows[$this->pointer++];
        return is_array($row) ? $row : null;
    }

    public function fetch_array($mode = MYSQLI_BOTH)
    {
        $assoc = $this->fetch_assoc();
        if ($assoc === null) {
            return null;
        }
        if ($mode === MYSQLI_ASSOC) {
            return $assoc;
        }
        $num = array_values($assoc);
        if ($mode === MYSQLI_NUM) {
            return $num;
        }
        return array_merge($assoc, $num);
    }

    public function fetch_all($mode = MYSQLI_ASSOC)
    {
        if ($mode === MYSQLI_ASSOC) {
            return $this->rows;
        }
        $out = array();
        foreach ($this->rows as $row) {
            if ($mode === MYSQLI_NUM) {
                $out[] = array_values($row);
            } else {
                $out[] = array_merge($row, array_values($row));
            }
        }
        return $out;
    }
}

class DBConnection
{
    /** @var D1Client|null */
    protected static $sharedClient = null;
    /** @var D1Client */
    protected $client;
    /** @var DBConnection */
    public $conn;
    /** @var string */
    public $error = '';
    /** @var int */
    public $insert_id = 0;
    /** @var int */
    public $affected_rows = 0;

    public function __construct()
    {
        if (self::$sharedClient === null) {
            self::$sharedClient = new D1Client();
        }
        $this->client = self::$sharedClient;
        $this->conn = $this;
    }

    public function __destruct()
    {
        // Stateless HTTP API client; nothing to close.
    }

    public function query($sql, array $params = array())
    {
        $this->error = '';
        $this->insert_id = 0;
        $this->affected_rows = 0;

        try {
            $res = $this->client->query($sql, $params);
            $rows = isset($res['results']) && is_array($res['results']) ? $res['results'] : array();
            $meta = isset($res['meta']) && is_array($res['meta']) ? $res['meta'] : array();
            $this->insert_id = isset($meta['last_row_id']) ? (int) $meta['last_row_id'] : 0;
            $this->affected_rows = isset($meta['changes']) ? (int) $meta['changes'] : 0;
            return new D1Result($rows, $meta);
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            error_log('DBConnection query error: ' . $this->error);
            return false;
        }
    }

    public function fetchOne($sql, array $params = array())
    {
        $res = $this->query($sql, $params);
        if (!$res || $res->num_rows === 0) {
            return null;
        }
        return $res->fetch_assoc();
    }

    public function fetchAll($sql, array $params = array())
    {
        $res = $this->query($sql, $params);
        if (!$res) {
            return array();
        }
        return $res->fetch_all(MYSQLI_ASSOC);
    }

    public function fetchValue($sql, array $params = array(), $default = null)
    {
        $row = $this->fetchOne($sql, $params);
        if ($row === null || empty($row)) {
            return $default;
        }
        return reset($row);
    }

    public function execute($sql, array $params = array())
    {
        $res = $this->query($sql, $params);
        return $res !== false;
    }

    public function batch(array $statements)
    {
        $this->error = '';
        try {
            return $this->client->batch($statements);
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            error_log('DBConnection batch error: ' . $this->error);
            return false;
        }
    }

    public function ping()
    {
        try {
            return $this->client->ping();
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }
}
