<?php
require_once __DIR__ . '/helpers/config.php';
require_once __DIR__ . '/helpers/url.php';

// Si estás logueado → panel
if (!empty($_SESSION['admin_id'])) {
    // Ya está logueado -> lo mandamos al dashboard
    header('Location: ' . admin_url('dashboard.php'));
    exit;
}

// Si NO está logueado -> lo mandamos al login
header('Location: ' . admin_url('auth/login.php'));
exit;