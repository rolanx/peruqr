<?php
// Ajusta estos valores a tu entorno:
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'peruqr');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ===== Base URL robusta =====
// ===== Base URL robusta (sirve en admin y público) =====
$__script = str_replace('\\','/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');

// Si estamos dentro de /admin/ -> el root_base es lo que hay antes de /admin/
$__pos = stripos($__script, '/admin/');

if ($__pos !== false) {
    $__root_base = substr($__script, 0, $__pos);     // ej: "/peruqr" o ""
} else {
    // Público: usa dirname del script (normalmente /peruqr/index.php -> "/peruqr")
    $__root_base = rtrim(dirname($__script), '/');    // ej: "/peruqr" o "/"
    if ($__root_base === '/') $__root_base = '';     // normaliza "/" -> ""
}

define('ROOT_BASE', rtrim($__root_base, '/'));       // "" o "/peruqr"
define('ADMIN_BASE', (ROOT_BASE ? ROOT_BASE : '') . '/admin');  // "/admin" o "/peruqr/admin"
// Seguridad de sesión
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');
session_name('peruqr_admin');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}