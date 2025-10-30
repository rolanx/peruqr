<?php
require_once __DIR__ . '/../helpers/config.php';
require_once __DIR__ . '/../helpers/url.php'; 
session_unset();
session_destroy();
header('Location: ' . admin_url('dashboard.php'));
exit;