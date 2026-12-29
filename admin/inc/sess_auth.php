<?php
if (session_status() === PHP_SESSION_NONE) {
    start_secure_session();
}

$currentScript = isset($_SERVER['SCRIPT_NAME']) ? basename((string) $_SERVER['SCRIPT_NAME']) : '';
$isLoginPage = ($currentScript === 'login.php');

if (!is_logged_in() && !$isLoginPage) {
    redirect('admin/login.php');
}
if (is_logged_in() && $isLoginPage) {
    redirect('admin/');
}
