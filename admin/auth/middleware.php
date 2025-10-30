<?php
require_once __DIR__ . '/../helpers/config.php';
require_once __DIR__ . '/../helpers/url.php';
function require_admin_login(): void {
    if (empty($_SESSION['admin_id'])) {
        header('Location: ' . admin_url('auth/login.php'));
        exit;
    }
}