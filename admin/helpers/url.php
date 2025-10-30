<?php
require_once __DIR__ . '/config.php';

function admin_url(string $path): string {
    // se asegura que siempre lleva correctamente /admin al inicio
    $path = '/' . ltrim($path, '/'); // fuerza que empiece con /
    return ADMIN_BASE . $path;
}