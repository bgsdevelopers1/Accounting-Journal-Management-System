<?php
require_once __DIR__ . '/config.php';

if (is_logged_in()) {
    redirect('admin/');
} else {
    redirect('admin/login.php');
}
