<?php
ob_start();

require_once __DIR__ . '/initialize.php';

$appTz = app_env('APP_TIMEZONE', 'UTC');
ini_set('date.timezone', $appTz);
date_default_timezone_set($appTz);

start_secure_session();

require_once __DIR__ . '/classes/DBConnection.php';
require_once __DIR__ . '/classes/SystemSettings.php';

$db = new DBConnection();
$conn = $db;

if (!function_exists('redirect')) {
    function redirect($url = '')
    {
        if (empty($url)) {
            return;
        }
        $target = base_url . ltrim($url, '/');
        if (!headers_sent()) {
            header('Location: ' . $target);
            exit;
        }
        echo '<script>location.href=' . json_for_js($target) . ';</script>';
        exit;
    }
}

if (!function_exists('validate_image')) {
    function validate_image($file)
    {
        if (!empty($file)) {
            $ex = explode('?', (string) $file, 2);
            $cleanFile = ltrim($ex[0], '/');
            $param = isset($ex[1]) && $ex[1] !== '' ? '?' . $ex[1] : '';
            if ($cleanFile !== '' && strpos($cleanFile, '..') === false && is_file(base_app . $cleanFile)) {
                return base_url . $cleanFile . $param;
            }
        }
        return base_url . 'dist/img/no-image-available.png';
    }
}

if (!function_exists('isMobileDevice')) {
    function isMobileDevice()
    {
        if (empty($_SERVER['HTTP_USER_AGENT'])) {
            return false;
        }
        $mobileAgents = array(
            '/iphone/i',
            '/ipod/i',
            '/ipad/i',
            '/android/i',
            '/blackberry/i',
            '/webos/i',
            '/mobile/i',
        );
        foreach ($mobileAgents as $pattern) {
            if (preg_match($pattern, (string) $_SERVER['HTTP_USER_AGENT'])) {
                return true;
            }
        }
        return false;
    }
}
