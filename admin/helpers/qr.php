<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

function site_origin(): string {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
    $scheme  = $isHttps ? 'https' : 'http';
    $host    = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host;
}

function site_base_path(): string {
    // Ya no usamos dirname(ADMIN_BASE). Usamos ROOT_BASE detectado en config.php
    return ROOT_BASE; // "" o "/peruqr"
}

function public_url_for_code(string $codigo_qr, string $tipo = 'persona'): string {
    $stmt = db()->prepare("SELECT slug FROM slugs WHERE codigo_qr = ? AND tipo = ? AND is_activo = 1 ORDER BY id DESC LIMIT 1");
    $stmt->execute([$codigo_qr, $tipo]);
    $slug = $stmt->fetchColumn();

    $segment = $slug ? $slug : $codigo_qr;
    // Resultado: https://host[/root_base]/segment/
    return rtrim(site_origin() . site_base_path(), '/') . '/' . $segment . '/';
}
/**
 * Carga la librería phpqrcode (ajusta rutas si la tienes en otro lado)
 */
function load_phpqrcode(): void {
    static $loaded = false;
    if ($loaded) return;

    $tryPaths = [
        __DIR__ . '/phpqrcode/phpqrcode.php',
        __DIR__ . '/../../lib/phpqrcode.php',
        __DIR__ . '/../../vendor/phpqrcode/phpqrcode.php',
        __DIR__ . '/../../vendor/phpqrcode/qrlib.php', // por si usas otro nombre
    ];

    foreach ($tryPaths as $p) {
        if (file_exists($p)) {
            require_once $p;
            $loaded = true;
            return;
        }
    }
    // Si llegamos aquí, no se encontró
    throw new RuntimeException('No se encontró phpqrcode.php. Coloca la librería y ajusta las rutas en helpers/qr.php');
}

/**
 * Emite un PNG de QR con el texto indicado.
 * $size: 3..10 aprox; $margin: 1..4
 */
function echo_qr_png(string $text, int $size = 6, int $margin = 1): void {
    load_phpqrcode();
    // QRcode::png($text, $outfile = false, $level = QR_ECLEVEL_L, $size = 3, $margin = 4, $saveandprint = false)
    if (!headers_sent()) {
        header('Content-Type: image/png');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    }
    \QRcode::png($text, false, QR_ECLEVEL_M, $size, $margin, false);
}