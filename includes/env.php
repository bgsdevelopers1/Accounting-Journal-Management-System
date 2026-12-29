<?php
/**
 * Environment variable loader.
 * Loads values from a local .env file without overwriting existing
 * server/container environment variables (e.g. Render dashboard env vars).
 */

if (!function_exists('load_env_file')) {
    function load_env_file($path = null)
    {
        if ($path === null) {
            $path = dirname(__DIR__) . '/.env';
        }
        if (!is_file($path) || !is_readable($path)) {
            return false;
        }

        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return false;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '#') === 0) {
                continue;
            }
            if (strpos($line, 'export ') === 0) {
                $line = trim(substr($line, 7));
            }
            $eqPos = strpos($line, '=');
            if ($eqPos === false) {
                continue;
            }

            $key = trim(substr($line, 0, $eqPos));
            $value = trim(substr($line, $eqPos + 1));
            if ($key === '') {
                continue;
            }

            $len = strlen($value);
            if ($len >= 2) {
                $first = $value[0];
                $last = $value[$len - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }

            // Never overwrite existing environment variables (Render/Docker/OS take precedence)
            $existing = getenv($key);
            if ($existing !== false && $existing !== '') {
                continue;
            }
            if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
                continue;
            }
            if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
                continue;
            }

            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        return true;
    }
}

if (!function_exists('app_env')) {
    function app_env($key, $default = null)
    {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return $val;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return $_ENV[$key];
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return $_SERVER[$key];
        }
        return $default;
    }
}

if (!function_exists('app_env_any')) {
    function app_env_any(array $keys, $default = null)
    {
        foreach ($keys as $key) {
            $val = app_env($key, null);
            if ($val !== null && $val !== '') {
                return $val;
            }
        }
        return $default;
    }
}

load_env_file();

if (!defined('CF_ACCOUNT_ID')) {
    define('CF_ACCOUNT_ID', (string) app_env_any(array('CLOUDFLARE_ACCOUNT_ID', 'CF_ACCOUNT_ID'), ''));
}
if (!defined('CF_API_TOKEN')) {
    define('CF_API_TOKEN', (string) app_env_any(array('CLOUDFLARE_API_TOKEN', 'CF_API_TOKEN', 'API_TOKEN'), ''));
}
if (!defined('CF_D1_DATABASE_ID')) {
    define('CF_D1_DATABASE_ID', (string) app_env_any(array('CLOUDFLARE_D1_DATABASE_ID', 'CF_D1_DATABASE_ID', 'D1_DATABASE_ID'), ''));
}
