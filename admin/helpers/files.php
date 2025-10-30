<?php
require_once __DIR__ . '/config.php';

function media_personas_root(): string {
    // /admin/helpers -> / (raíz del proyecto)
    $root = realpath(__DIR__ . '/../../');
    if ($root === false) { throw new RuntimeException('No se pudo resolver la raíz del proyecto'); }
    $dir = $root . DIRECTORY_SEPARATOR . 'media' . DIRECTORY_SEPARATOR . 'personas';
    if (!is_dir($dir)) {
        if (!mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('No se pudo crear el directorio de media/personas');
        }
    }
    return $dir;
}

function media_personas_dir_for(string $codigo_qr): string {
    $codigo_qr = strtoupper($codigo_qr);
    $dir = media_personas_root() . DIRECTORY_SEPARATOR . $codigo_qr;
    if (!is_dir($dir)) {
        if (!mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('No se pudo crear la carpeta del código ' . $codigo_qr);
        }
    }
    return $dir;
}

function list_media_indices(string $codigo_qr): array {
    $dir = media_personas_dir_for($codigo_qr);
    $files = glob($dir . DIRECTORY_SEPARATOR . $codigo_qr . '_*.*') ?: [];
    $indices = [];
    foreach ($files as $f) {
        $base = basename($f);
        if (preg_match('/^' . preg_quote($codigo_qr, '/') . '_(\d+)\.[a-z0-9]+$/i', $base, $m)) {
            $indices[] = (int)$m[1];
        }
    }
    sort($indices, SORT_NUMERIC);
    return $indices;
}

function next_media_index(string $codigo_qr): int {
    $indices = list_media_indices($codigo_qr);
    if (!$indices) return 1;
    return (int)max($indices) + 1;
}

function ext_for_uploaded(string $mime, string $name): ?string {
    $map = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'video/mp4'  => 'mp4',
    ];
    if (isset($map[$mime])) return $map[$mime];
    // fallback por nombre
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    return in_array($ext, ['jpg','jpeg','png','mp4']) ? ($ext === 'jpeg' ? 'jpg' : $ext) : null;
}

/**
 * Guarda múltiples archivos en /media/personas/{codigo}/ con el patrón {CODIGO}_{n}.{ext}
 * Retorna lista de nombres de archivo guardados.
 */
function save_uploaded_media_for_code(string $codigo_qr, array $files, int $max_img_mb = 5, int $max_vid_mb = 100): array {
    $saved = [];
    if (!isset($files['name']) || !is_array($files['name'])) return $saved;

    $dir = media_personas_dir_for($codigo_qr);

    $count = count($files['name']);
    for ($i = 0; $i < $count; $i++) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;

        $tmp  = $files['tmp_name'][$i];
        $name = $files['name'][$i];
        $type = mime_content_type($tmp) ?: ($files['type'][$i] ?? '');
        $size = (int)($files['size'][$i] ?? 0);

        $ext = ext_for_uploaded($type, $name);
        if (!$ext) continue; // extensión/mime no permitidos

        // límites por tipo
        $isVideo = ($ext === 'mp4');
        $maxBytes = ($isVideo ? $max_vid_mb : $max_img_mb) * 1024 * 1024;
        if ($size <= 0 || $size > $maxBytes) continue;

        $idx = next_media_index($codigo_qr);
        $dest = $dir . DIRECTORY_SEPARATOR . $codigo_qr . '_' . $idx . '.' . $ext;

        if (!move_uploaded_file($tmp, $dest)) continue;

        $saved[] = basename($dest);
    }
    return $saved;
}