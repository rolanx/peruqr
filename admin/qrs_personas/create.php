<?php
require_once __DIR__ . '/../auth/middleware.php';
require_admin_login();

require_once __DIR__ . '/../helpers/config.php';
require_once __DIR__ . '/../helpers/db.php';
require_once __DIR__ . '/../helpers/csrf.php';
require_once __DIR__ . '/../helpers/validators.php';
require_once __DIR__ . '/../helpers/files.php';
require_once __DIR__ . '/../helpers/url.php'; 

// Helpers locales
function generate_code_qr(PDO $pdo): string {
    do {
        $code = strtoupper(bin2hex(random_bytes(4))); // 8 hex → reducimos a 6 alfanum personalizados
        // convertir a alfanum (A-Z0-9) y recortar a 6
        $code = substr(strtoupper(preg_replace('/[^A-Z0-9]/', '', base_convert(bin2hex(random_bytes(4)), 16, 36))), 0, 6);
        if (strlen($code) < 6) $code = str_pad($code, 6, 'A');
        $stmt = $pdo->prepare("SELECT 1 FROM qrs_personas WHERE codigo_qr = ? LIMIT 1");
        $stmt->execute([$code]);
    } while ($stmt->fetch());
    return $code;
}

function is_valid_code(string $v): bool {
    return (bool) preg_match('/^[A-Z0-9]{6}$/', $v);
}

function normalize_slug(?string $slug): ?string {
    if (!$slug) return null;
    $slug = trim(mb_strtolower($slug, 'UTF-8'));
    // reemplaza espacios y tildes/ñ -> sin diacríticos (básico)
    $slug = iconv('UTF-8', 'ASCII//TRANSLIT', $slug);
    $slug = preg_replace('/[^a-z0-9\-]+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug ?: null;
}

$err = '';
$ok  = '';
$data = [
    'codigo_qr' => '',
    'titulo'    => '',
    'subtitulo' => '',
    'descripcion'=> '',
    'template'  => '',
    'slug'      => ''
];

$templates_persona = ['halloween','romantico','navidad'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['codigo_qr']  = strtoupper(clean($_POST['codigo_qr'] ?? ''));
    $data['titulo']     = clean($_POST['titulo'] ?? '');
    $data['subtitulo']  = clean($_POST['subtitulo'] ?? '');
    $data['descripcion']= clean($_POST['descripcion'] ?? '');
    $data['template']   = clean($_POST['template'] ?? '');
    $data['slug']       = normalize_slug($_POST['slug'] ?? '');

    if (!csrf_verify()) {
        $err = 'Solicitud inválida. Refresca la página e inténtalo de nuevo.';
    } elseif ($data['titulo'] === '' || $data['template'] === '' || !in_array($data['template'], $templates_persona, true)) {
        $err = 'Completa Título y elige un Template válido.';
    } else {
        try {
            $pdo = db();
            $pdo->beginTransaction();

            // Código QR
            if ($data['codigo_qr'] === '') {
                $data['codigo_qr'] = generate_code_qr($pdo);
            } elseif (!is_valid_code($data['codigo_qr'])) {
                throw new RuntimeException('El código debe tener 6 caracteres alfanuméricos (A–Z, 0–9).');
            } else {
                $chk = $pdo->prepare("SELECT 1 FROM qrs_personas WHERE codigo_qr = ? LIMIT 1");
                $chk->execute([$data['codigo_qr']]);
                if ($chk->fetch()) throw new RuntimeException('Ese código ya existe. Deja el campo vacío para generar uno.');
            }

            // Insert QR
            $ins = $pdo->prepare("INSERT INTO qrs_personas (codigo_qr, titulo, subtitulo, descripcion, template, estado) VALUES (?,?,?,?,?, 'activo')");
            $ins->execute([$data['codigo_qr'], $data['titulo'], $data['subtitulo'], $data['descripcion'], $data['template']]);

            // Slug opcional
            if ($data['slug']) {
                // Verificar unicidad global
                $s = $pdo->prepare("SELECT 1 FROM slugs WHERE slug = ? LIMIT 1");
                $s->execute([$data['slug']]);
                if ($s->fetch()) throw new RuntimeException('Ese slug ya está en uso.');
                $insS = $pdo->prepare("INSERT INTO slugs (slug, tipo, codigo_qr, is_activo) VALUES (?, 'persona', ?, 1)");
                $insS->execute([$data['slug'], $data['codigo_qr']]);
            }

            // Subida de archivos
            $saved = [];
            if (!empty($_FILES['media']) && is_array($_FILES['media']['name'])) {
                $saved = save_uploaded_media_for_code($data['codigo_qr'], $_FILES['media'], 5, 100);
                if ($saved) {
                    // media_principal = el primero guardado
                    $upd = $pdo->prepare("UPDATE qrs_personas SET media_principal = ? WHERE codigo_qr = ?");
                    $upd->execute([$saved[0], $data['codigo_qr']]);
                }
            }

            $pdo->commit();
            // Redirigimos al listado con mensaje simple (o te llevo al edit luego)
            header('Location: ' . admin_url('qrs_personas/index.php?created=1&codigo=' . urlencode($data['codigo_qr'])));
            exit;
        } catch (Throwable $e) {
            if ($pdo && $pdo->inTransaction()) $pdo->rollBack();
            $err = 'Error: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>PERUQR · Crear QR Persona</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    :root { font-family: system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial; }
    body { background:#0b1220; color:#e5e7eb; margin:0; }
    header { display:flex; justify-content:space-between; align-items:center; padding:16px 22px; background:#0f172a; position:sticky; top:0; }
    .brand { font-weight:700; }
    .wrap { max-width:900px; margin:22px auto; padding:0 16px; }
    .card { background:#111827; padding:18px; border-radius:14px; box-shadow:0 10px 25px rgba(0,0,0,.25); }
    .row { display:grid; grid-template-columns: 1fr 1fr; gap:14px; }
    label { font-size:13px; color:#cbd5e1; margin-bottom:6px; display:block; }
    input[type=text], input[type=file], textarea, select {
      width:100%; padding:10px 12px; border-radius:10px; border:1px solid #334155; background:#0b1220; color:#e5e7eb;
    }
    textarea { min-height:100px; resize:vertical; }
    .btn { display:inline-block; background:#2563eb; color:#fff; padding:10px 14px; border-radius:10px; text-decoration:none; font-weight:600; border:0; cursor:pointer; }
    .btn.secondary { background:#16a34a; }
    .err { background:#7f1d1d; color:#fecaca; padding:10px 12px; border-radius:10px; margin-bottom:12px; font-size:14px; }
    .ok { background:#065f46; color:#d1fae5; padding:10px 12px; border-radius:10px; margin-bottom:12px; font-size:14px; }
  </style>
</head>
<body>
<header>
  <div class="brand">PERUQR · Admin</div>
  <div>
    <a class="btn" href="<?= htmlspecialchars(admin_url('qrs_personas/index.php')) ?>">Volver al listado</a>
    <a class="btn" href="<?= htmlspecialchars(admin_url('auth/logout.php')) ?>" style="background:#334155;">Salir</a>
  </div>
</header>

<div class="wrap">
  <h2 style="margin-top:0;">Crear QR · Persona</h2>

  <?php if ($err): ?><div class="err"><?= $err ?></div><?php endif; ?>
  <?php if ($ok): ?><div class="ok"><?= $ok ?></div><?php endif; ?>

  <form class="card" method="post" enctype="multipart/form-data" action="">
    <div class="row">
      <div>
        <label for="codigo_qr">Código QR (opcional: si lo dejas vacío se genera)</label>
        <input type="text" id="codigo_qr" name="codigo_qr" maxlength="6" value="<?= htmlspecialchars($data['codigo_qr'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Ej: A45BL4">
      </div>
      <div>
        <label for="slug">Slug (opcional, URL amigable)</label>
        <input type="text" id="slug" name="slug" value="<?= htmlspecialchars($data['slug'], ENT_QUOTES, 'UTF-8') ?>" placeholder="ej: maria-15anos">
      </div>
    </div>

    <div class="row" style="margin-top:12px;">
      <div>
        <label for="titulo">Título *</label>
        <input type="text" id="titulo" name="titulo" required value="<?= htmlspecialchars($data['titulo'], ENT_QUOTES, 'UTF-8') ?>">
      </div>
      <div>
        <label for="subtitulo">Subtítulo</label>
        <input type="text" id="subtitulo" name="subtitulo" value="<?= htmlspecialchars($data['subtitulo'], ENT_QUOTES, 'UTF-8') ?>">
      </div>
    </div>

    <div style="margin-top:12px;">
      <label for="descripcion">Descripción</label>
      <textarea id="descripcion" name="descripcion"><?= htmlspecialchars($data['descripcion'], ENT_QUOTES, 'UTF-8') ?></textarea>
    </div>

    <div class="row" style="margin-top:12px;">
      <div>
        <label for="template">Template *</label>
        <select id="template" name="template" required>
          <option value="">Elige un template</option>
          <?php foreach ($templates_persona as $tpl): ?>
            <option value="<?= $tpl ?>" <?= $data['template']===$tpl?'selected':'' ?>><?= $tpl ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="media">Archivos (imágenes jpg/png y/o videos mp4) — puedes subir varios</label>
        <input type="file" id="media" name="media[]" multiple accept=".jpg,.jpeg,.png,.mp4">
      </div>
    </div>

    <?= csrf_input(); ?>

    <div style="margin-top:16px; display:flex; gap:10px;">
      <button class="btn" type="submit">Guardar</button>
      <a class="btn secondary" href="<?= htmlspecialchars(admin_url('qrs_personas/index.php')) ?>">Cancelar</a>
    </div>
  </form>
</div>
</body>
</html>