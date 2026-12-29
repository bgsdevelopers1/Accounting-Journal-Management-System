<?php
/**
 * Security, session, escaping, URL, authorization, and upload helpers.
 * Compatible with PHP 7.4+ and PHP 8.2+.
 */

if (!function_exists('is_https_request')) {
    function is_https_request()
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $proto = strtolower(trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
            if ($proto === 'https') {
                return true;
            }
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
            return true;
        }
        return false;
    }
}

if (!function_exists('detect_base_url')) {
    function detect_base_url()
    {
        $configured = getenv('APP_URL');
        if ($configured !== false && trim($configured) !== '') {
            return rtrim(trim($configured), '/') . '/';
        }

        $scheme = is_https_request() ? 'https' : 'http';
        $host = 'localhost';
        if (!empty($_SERVER['HTTP_X_FORWARDED_HOST'])) {
            $host = trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_HOST'])[0]);
        } elseif (!empty($_SERVER['HTTP_HOST'])) {
            $host = trim((string) $_SERVER['HTTP_HOST']);
        } elseif (!empty($_SERVER['SERVER_NAME'])) {
            $host = trim((string) $_SERVER['SERVER_NAME']);
        }
        // Basic host sanitization
        $host = preg_replace('/[^a-zA-Z0-9.\-:\[\]]/', '', $host);
        if ($host === '') {
            $host = 'localhost';
        }

        // Determine URL path relative to project root
        $projectRoot = str_replace('\\', '/', realpath(dirname(__DIR__)));
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'])) : '';
        $subPath = '';
        if ($docRoot !== '' && strpos($projectRoot, $docRoot) === 0) {
            $subPath = substr($projectRoot, strlen($docRoot));
        }
        $subPath = trim(str_replace('\\', '/', $subPath), '/');

        return $scheme . '://' . $host . '/' . ($subPath !== '' ? $subPath . '/' : '');
    }
}

if (!function_exists('start_secure_session')) {
    function start_secure_session()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');

        $params = array(
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => is_https_request(),
            'httponly' => true,
            'samesite' => 'Lax',
        );
        session_set_cookie_params($params);
        session_name('AJMSSESSID');
        session_start();
    }
}

if (!function_exists('e')) {
    function e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('json_for_js')) {
    function json_for_js($data)
    {
        return json_encode(
            $data,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE
        );
    }
}

if (!function_exists('is_valid_date')) {
    function is_valid_date($date)
    {
        if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        $dt = DateTime::createFromFormat('Y-m-d', $date);
        return $dt && $dt->format('Y-m-d') === $date;
    }
}

if (!function_exists('current_user_id')) {
    function current_user_id()
    {
        return isset($_SESSION['userdata']['id']) ? (int) $_SESSION['userdata']['id'] : 0;
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in()
    {
        return current_user_id() > 0 && isset($_SESSION['userdata']['login_type']) && (int) $_SESSION['userdata']['login_type'] === 1;
    }
}

if (!function_exists('is_admin_user')) {
    function is_admin_user()
    {
        return is_logged_in() && isset($_SESSION['userdata']['type']) && (int) $_SESSION['userdata']['type'] === 1;
    }
}

if (!function_exists('require_post_request')) {
    function require_post_request()
    {
        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
        if ($method !== 'POST') {
            http_response_code(405);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('status' => 'failed', 'msg' => 'Method not allowed.'));
            exit;
        }
    }
}

if (!function_exists('require_auth_json')) {
    function require_auth_json()
    {
        if (!is_logged_in()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('status' => 'failed', 'msg' => 'Unauthorized. Please sign in.'));
            exit;
        }
    }
}

if (!function_exists('require_admin_json')) {
    function require_admin_json()
    {
        if (!is_logged_in()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('status' => 'failed', 'msg' => 'Unauthorized. Please sign in.'));
            exit;
        }
        if (!is_admin_user()) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('status' => 'failed', 'msg' => 'Access denied. Administrator privileges required.'));
            exit;
        }
    }
}

if (!function_exists('require_auth_page')) {
    function require_auth_page()
    {
        if (!is_logged_in()) {
            http_response_code(401);
            echo '<div class="alert alert-danger m-3">Session expired. Please <a href="' . e(base_url . 'admin/login.php') . '">sign in</a> again.</div>';
            exit;
        }
    }
}

if (!function_exists('require_admin_page')) {
    function require_admin_page()
    {
        require_auth_page();
        if (!is_admin_user()) {
            http_response_code(403);
            echo '<div class="alert alert-danger m-3"><i class="fas fa-ban"></i> Access Denied. Administrator privileges required.</div>';
            exit;
        }
    }
}

if (!function_exists('validate_and_save_image')) {
    /**
     * Validate an uploaded image and re-encode it as a clean PNG.
     * Returns ['ok' => bool, 'error' => string|null].
     */
    function validate_and_save_image(array $file, $destPath, $newWidth, $newHeight, $preserveAlpha = false, $maxBytes = 5242880)
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            return array('ok' => false, 'error' => 'Invalid file upload parameters.');
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return array('ok' => false, 'error' => 'Image upload failed (code ' . (int) $file['error'] . ').');
        }
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return array('ok' => false, 'error' => 'Uploaded file could not be verified.');
        }
        if (!isset($file['size']) || (int) $file['size'] <= 0 || (int) $file['size'] > $maxBytes) {
            return array('ok' => false, 'error' => 'Image must be smaller than 5 MB.');
        }

        $tmpPath = $file['tmp_name'];
        $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
        $mime = $finfo ? finfo_file($finfo, $tmpPath) : @mime_content_type($tmpPath);
        if ($finfo) {
            finfo_close($finfo);
        }

        $allowed = array('image/png', 'image/jpeg', 'image/webp');
        if (!in_array($mime, $allowed, true)) {
            return array('ok' => false, 'error' => 'Only PNG, JPEG, and WebP images are allowed.');
        }

        $size = @getimagesize($tmpPath);
        if ($size === false || empty($size[0]) || empty($size[1])) {
            return array('ok' => false, 'error' => 'Uploaded file is not a valid image.');
        }
        list($width, $height) = $size;

        $dir = dirname($destPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        if ($mime === 'image/png') {
            $gdImg = @imagecreatefrompng($tmpPath);
        } elseif ($mime === 'image/jpeg') {
            $gdImg = @imagecreatefromjpeg($tmpPath);
        } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
            $gdImg = @imagecreatefromwebp($tmpPath);
        } else {
            return array('ok' => false, 'error' => 'Unsupported image format.');
        }

        if (!$gdImg) {
            return array('ok' => false, 'error' => 'Failed to decode uploaded image.');
        }

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        if ($preserveAlpha) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefill($canvas, 0, 0, $transparent);
        } else {
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefill($canvas, 0, 0, $white);
        }

        imagecopyresampled($canvas, $gdImg, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        $saved = @imagepng($canvas, $destPath);
        imagedestroy($gdImg);
        imagedestroy($canvas);

        if (!$saved) {
            return array('ok' => false, 'error' => 'Failed to write processed image to disk.');
        }

        return array('ok' => true, 'error' => null);
    }
}

if (!function_exists('get_admin_page_allowlist')) {
    /**
     * Strict allowlist for admin/index.php ?page= routing.
     * Maps page slug => ['file' => relative path, 'admin_only' => bool].
     */
    function get_admin_page_allowlist()
    {
        return array(
            'home' => array('file' => 'home.php', 'admin_only' => false),
            'journals' => array('file' => 'journals/index.php', 'admin_only' => false),
            'reports/trial_balance' => array('file' => 'reports/trial_balance.php', 'admin_only' => false),
            'reports/working_trial_balance' => array('file' => 'reports/working_trial_balance.php', 'admin_only' => false),
            'user' => array('file' => 'user/index.php', 'admin_only' => false),
            'groups' => array('file' => 'groups/index.php', 'admin_only' => true),
            'accounts' => array('file' => 'accounts/index.php', 'admin_only' => true),
            'user/list' => array('file' => 'user/list.php', 'admin_only' => true),
            'user/manage_user' => array('file' => 'user/manage_user.php', 'admin_only' => true),
            'system_info' => array('file' => 'system_info/index.php', 'admin_only' => true),
        );
    }
}

if (!function_exists('format_num')) {
    function format_num($number)
    {
        $num = (float) $number;
        if (abs($num - round($num)) < 0.00001) {
            return number_format($num, 0);
        }
        return rtrim(rtrim(number_format($num, 2, '.', ','), '0'), '.');
    }
}
