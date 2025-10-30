<?php
// /public/index.php
// Router de landing público (Personas por ahora)

define('PUB_ROOT', __DIR__);

require_once __DIR__ . '/admin/helpers/config.php';
require_once __DIR__ . '/admin/helpers/db.php';

// Helpers básicos
function is_code6($s) { return (bool) preg_match('/^[A-Z0-9]{6}$/', strtoupper($s)); }
function site_origin() {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
    $scheme  = $isHttps ? 'https' : 'http';
    $host    = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host;
}
function root_base() { return ROOT_BASE ?: ''; } // "" o "/peruqr"

$segment = trim($_GET['segment'] ?? '', "/ \t\r\n");
if ($segment === '') {
    // home simple (opcional)
    http_response_code(404);
    echo "<h1>404</h1>";
    exit;
}

$pdo = db();

// 1) ¿Es slug activo (persona)?
$stmt = $pdo->prepare("SELECT codigo_qr FROM slugs WHERE slug = ? AND tipo='persona' AND is_activo=1 LIMIT 1");
$stmt->execute([$segment]);
$codigo = $stmt->fetchColumn();

if ($codigo) {
    // encontrado por slug
    $by_slug = true;
} else {
    // 2) ¿Es un código de 6?
    if (is_code6($segment)) {
        $segment = strtoupper($segment);
        $st = $pdo->prepare("SELECT codigo_qr FROM qrs_personas WHERE codigo_qr = ? AND estado='activo' LIMIT 1");
        $st->execute([$segment]);
        $codigo = $st->fetchColumn();
        $by_slug = false;
    }
}

// No encontrado
if (!$codigo) {
    http_response_code(404);
    include __DIR__ . '/not_found.php';
    exit;
}

// Si entré por código y existe slug activo, redirigir a /slug/
if (!$by_slug) {
    $s2 = $pdo->prepare("SELECT slug FROM slugs WHERE codigo_qr = ? AND tipo='persona' AND is_activo=1 ORDER BY id DESC LIMIT 1");
    $s2->execute([$codigo]);
    $slug = $s2->fetchColumn();
    if ($slug) {
        $to = rtrim(site_origin() . root_base(), '/') . '/' . $slug . '/';
        header("Location: $to", true, 301);
        exit;
    }
}

// Cargar QR persona
$q = $pdo->prepare("SELECT codigo_qr, titulo, subtitulo, descripcion, template, media_principal, updated_at 
                    FROM qrs_personas 
                    WHERE codigo_qr = ? AND estado='activo' LIMIT 1");
$q->execute([$codigo]);
$qr = $q->fetch();

if (!$qr) {
    http_response_code(404);
    include __DIR__ . '/not_found.php';
    exit;
}

// Media (separadas)
$media_dir = realpath(__DIR__ . '/../media/personas/' . $codigo) ?: null;
$images = $videos = [];

if ($media_dir && is_dir($media_dir)) {
    $files = glob($media_dir . DIRECTORY_SEPARATOR . $codigo . '_*.*') ?: [];
    sort($files, SORT_NATURAL);
    foreach ($files as $f) {
        $bn = basename($f);
        if (preg_match('/\.(jpg|jpeg|png)$/i', $bn)) $images[] = $bn;
        elseif (preg_match('/\.mp4$/i', $bn)) $videos[] = $bn;
    }
}

// URL base pública a la media
$media_base_url = rtrim(site_origin() . root_base(), '/') . '/media/personas/' . $codigo . '/';

// Ordenar para mostrar primero el principal (si existe en su grupo)
$principal = $qr['media_principal'] ?? null;
if ($principal) {
    if (($k = array_search($principal, $images, true)) !== false) {
        array_splice($images, $k, 1);
        array_unshift($images, $principal);
    } elseif (($k = array_search($principal, $videos, true)) !== false) {
        array_splice($videos, $k, 1);
        array_unshift($videos, $principal);
    }
}

// Render
$template = $qr['template'] ?: 'romantico'; // default
$canonical = rtrim(site_origin() . root_base(), '/') . '/' . ($by_slug ? $segment : $codigo) . '/';
$page = [
    'title' => $qr['titulo'] ?: 'PeruQR',
    'desc'  => $qr['subtitulo'] ?: $qr['descripcion'] ?: 'Recuerdos digitales por PeruQR',
    'canonical' => $canonical,
    'updated_at'=> $qr['updated_at'] ?? null,
];

include __DIR__ . '/persona_view.php';