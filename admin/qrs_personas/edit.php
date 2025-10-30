<?php
// /admin/qrs_personas/edit.php
require_once __DIR__ . '/../auth/middleware.php';
require_admin_login();

require_once __DIR__ . '/../helpers/config.php';
require_once __DIR__ . '/../helpers/db.php';
require_once __DIR__ . '/../helpers/csrf.php';
require_once __DIR__ . '/../helpers/validators.php';
require_once __DIR__ . '/../helpers/url.php';
require_once __DIR__ . '/../helpers/files.php';

$templates_persona = ['halloween','romantico','navidad'];

function is_valid_code(string $v): bool {
    return (bool) preg_match('/^[A-Z0-9]{6}$/', $v);
}
function normalize_slug(?string $slug): ?string {
    if (!$slug) return null;
    $slug = trim(mb_strtolower($slug, 'UTF-8'));
    $slug = iconv('UTF-8', 'ASCII//TRANSLIT', $slug);
    $slug = preg_replace('/[^a-z0-9\-]+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug ?: null;
}
/** Permite solo nombres {CODIGO}_{n}.ext (jpg|png|mp4) */
function is_allowed_media_filename(string $codigo, string $fname): bool {
    return (bool) preg_match('/^' . preg_quote($codigo, '/') . '_(\d+)\.(jpg|jpeg|png|mp4)$/i', $fname);
}

// ---------- Cargar QR ----------
$codigo = strtoupper(trim($_GET['codigo'] ?? ''));
if (!is_valid_code($codigo)) {
    header('Location: ' . admin_url('qrs_personas/index.php'));
    exit;
}

$pdo = db();
$stmt = $pdo->prepare("SELECT * FROM qrs_personas WHERE codigo_qr = ? LIMIT 1");
$stmt->execute([$codigo]);
$qr = $stmt->fetch();
if (!$qr) {
    header('Location: ' . admin_url('qrs_personas/index.php'));
    exit;
}

// Slug activo
$s = $pdo->prepare("SELECT slug FROM slugs WHERE codigo_qr = ? AND tipo='persona' AND is_activo=1 ORDER BY id DESC LIMIT 1");
$s->execute([$codigo]);
$slug_activo = $s->fetchColumn() ?: '';

// Media actual
$media_dir = media_personas_dir_for($codigo);
$all_files = glob($media_dir . DIRECTORY_SEPARATOR . $codigo . '_*.*') ?: [];
sort($all_files, SORT_NATURAL);
$all_basenames = array_map('basename', $all_files);

// Separar imágenes y videos
$images = [];
$videos = [];
foreach ($all_basenames as $f) {
    if (preg_match('/\.(jpg|jpeg|png)$/i', $f)) $images[] = $f;
    elseif (preg_match('/\.mp4$/i', $f)) $videos[] = $f;
}

$err = '';
$ok  = '';

// ---------- POST: eliminar archivo ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_action'] ?? '') === 'delete_media') {
    if (!csrf_verify()) {
        $err = 'Solicitud inválida. Refresca la página e inténtalo nuevamente.';
    } else {
        $fname = trim($_POST['filename'] ?? '');
        if (!$fname || !is_allowed_media_filename($codigo, $fname)) {
            $err = 'Nombre de archivo inválido.';
        } else {
            $full = $media_dir . DIRECTORY_SEPARATOR . $fname;
            if (!file_exists($full)) {
                $err = 'El archivo no existe.';
            } else {
                try {
                    $pdo->beginTransaction();

                    $wasPrincipal = ($qr['media_principal'] === $fname);

                    if (!unlink($full)) {
                        throw new RuntimeException('No se pudo eliminar el archivo del servidor.');
                    }

                    // Recalcular listas
                    $all_files = glob($media_dir . DIRECTORY_SEPARATOR . $codigo . '_*.*') ?: [];
                    sort($all_files, SORT_NATURAL);
                    $all_basenames = array_map('basename', $all_files);

                    // Re-separar
                    $images = [];
                    $videos = [];
                    foreach ($all_basenames as $f) {
                        if (preg_match('/\.(jpg|jpeg|png)$/i', $f)) $images[] = $f;
                        elseif (preg_match('/\.mp4$/i', $f)) $videos[] = $f;
                    }

                    // Reasignar principal si era el que borramos
                    if ($wasPrincipal) {
                        $newPrincipal = $all_basenames[0] ?? null;
                        $upd = $pdo->prepare("UPDATE qrs_personas SET media_principal = ? WHERE codigo_qr = ? LIMIT 1");
                        $upd->execute([$newPrincipal, $codigo]);
                        $qr['media_principal'] = $newPrincipal;
                    }

                    $pdo->commit();
                    header('Location: ' . admin_url('qrs_personas/edit.php?codigo=' . urlencode($codigo) . '&ok=1'));
                    exit;
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $err = 'Error al eliminar: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
                }
            }
        }
    }
}

// ---------- POST: guardar cambios (textos/slug/principal + subir nuevos) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_action'] ?? '') === 'save') {
    if (!csrf_verify()) {
        $err = 'Solicitud inválida. Refresca la página e inténtalo de nuevo.';
    } else {
        $titulo      = clean($_POST['titulo'] ?? $qr['titulo'] ?? '');
        $subtitulo   = clean($_POST['subtitulo'] ?? $qr['subtitulo'] ?? '');
        $descripcion = clean($_POST['descripcion'] ?? $qr['descripcion'] ?? '');
        $template    = clean($_POST['template'] ?? $qr['template'] ?? '');
        $slug_nuevo  = normalize_slug($_POST['slug'] ?? $slug_activo);
        $principal   = clean($_POST['media_principal'] ?? '');

        if ($titulo === '' || $template === '' || !in_array($template, $templates_persona, true)) {
            $err = 'Completa Título y elige un Template válido.';
        } else {
            try {
                $pdo->beginTransaction();

                // Subir nuevos archivos
                $saved = [];
                if (!empty($_FILES['media']) && is_array($_FILES['media']['name'])) {
                    $saved = save_uploaded_media_for_code($codigo, $_FILES['media'], 5, 100);
                    if ($saved) {
                        // Refrescar listas
                        $all_files = glob($media_dir . DIRECTORY_SEPARATOR . $codigo . '_*.*') ?: [];
                        sort($all_files, SORT_NATURAL);
                        $all_basenames = array_map('basename', $all_files);
                        $images = [];
                        $videos = [];
                        foreach ($all_basenames as $f) {
                            if (preg_match('/\.(jpg|jpeg|png)$/i', $f)) $images[] = $f;
                            elseif (preg_match('/\.mp4$/i', $f)) $videos[] = $f;
                        }
                    }
                }

                // Principal
                $media_principal = $qr['media_principal'];
                if ($principal !== '') {
                    if (in_array($principal, $all_basenames, true)) {
                        $media_principal = $principal;
                    } else {
                        throw new RuntimeException('La imagen/video principal seleccionada no existe.');
                    }
                } else {
                    if (!$media_principal && !empty($all_basenames)) {
                        $media_principal = $all_basenames[0];
                    }
                }

                // Guardar base
                $upd = $pdo->prepare("UPDATE qrs_personas 
                    SET titulo=?, subtitulo=?, descripcion=?, template=?, media_principal=?, updated_at=NOW()
                    WHERE codigo_qr=? LIMIT 1");
                $upd->execute([$titulo, $subtitulo, $descripcion, $template, $media_principal, $codigo]);

                // Slug: cambio con historial
                if ($slug_nuevo !== $slug_activo) {
                    if ($slug_nuevo) {
                        $chk = $pdo->prepare("SELECT 1 FROM slugs WHERE slug=? LIMIT 1");
                        $chk->execute([$slug_nuevo]);
                        if ($chk->fetch()) {
                            throw new RuntimeException('Ese slug ya está en uso.');
                        }
                    }
                    $pdo->prepare("UPDATE slugs SET is_activo=0 WHERE codigo_qr=? AND tipo='persona' AND is_activo=1")
                        ->execute([$codigo]);
                    if ($slug_nuevo) {
                        $pdo->prepare("INSERT INTO slugs (slug, tipo, codigo_qr, is_activo) VALUES (?, 'persona', ?, 1)")
                            ->execute([$slug_nuevo, $codigo]);
                        $slug_activo = $slug_nuevo;
                    } else {
                        $slug_activo = '';
                    }
                }

                $pdo->commit();
                header('Location: ' . admin_url('qrs_personas/edit.php?codigo=' . urlencode($codigo) . '&ok=1'));
                exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $err = 'Error: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            }
        }
    }
}

// Post redirect message
if (isset($_GET['ok'])) {
    $ok = 'Cambios guardados correctamente.';
    // refrescar QR
    $stmt = $pdo->prepare("SELECT * FROM qrs_personas WHERE codigo_qr = ? LIMIT 1");
    $stmt->execute([$codigo]);
    $qr = $stmt->fetch();
    $s = $pdo->prepare("SELECT slug FROM slugs WHERE codigo_qr = ? AND tipo='persona' AND is_activo=1 ORDER BY id DESC LIMIT 1");
    $s->execute([$codigo]);
    $slug_activo = $s->fetchColumn() ?: '';
    // refrescar media
    $all_files = glob($media_dir . DIRECTORY_SEPARATOR . $codigo . '_*.*') ?: [];
    sort($all_files, SORT_NATURAL);
    $all_basenames = array_map('basename', $all_files);
    $images = [];
    $videos = [];
    foreach ($all_basenames as $f) {
        if (preg_match('/\.(jpg|jpeg|png)$/i', $f)) $images[] = $f;
        elseif (preg_match('/\.mp4$/i', $f)) $videos[] = $f;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>PERUQR · Editar QR Persona (<?= htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8') ?>)</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    :root { font-family: system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial; }
    body { background:#0b1220; color:#e5e7eb; margin:0; }
    header { display:flex; justify-content:space-between; align-items:center; padding:16px 22px; background:#0f172a; position:sticky; top:0; }
    .brand { font-weight:700; }
    .wrap { max-width:1100px; margin:22px auto; padding:0 16px; }
    .grid { display:grid; grid-template-columns: 1fr 1fr; gap:16px; }
    .card { background:#111827; padding:18px; border-radius:14px; box-shadow:0 10px 25px rgba(0,0,0,.25); }
    label { font-size:13px; color:#cbd5e1; margin-bottom:6px; display:block; }
    input[type=text], textarea, select, input[type=file] {
      width:100%; padding:10px 12px; border-radius:10px; border:1px solid #334155; background:#0b1220; color:#e5e7eb;
    }
    textarea { min-height:110px; resize:vertical; }
    .btn { display:inline-block; background:#2563eb; color:#fff; padding:10px 14px; border-radius:10px; text-decoration:none; font-weight:600; border:0; cursor:pointer; }
    .btn.muted { background:#334155; }
    .btn.danger { background:#dc2626; }
    .ok { background:#065f46; color:#d1fae5; padding:10px 12px; border-radius:10px; margin-bottom:12px; font-size:14px; }
    .err { background:#7f1d1d; color:#fecaca; padding:10px 12px; border-radius:10px; margin-bottom:12px; font-size:14px; }
    .media-grid { display:grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap:12px; }
    .media-item { background:#0b1220; border:1px solid #334155; border-radius:10px; padding:8px; }
    .thumb { height:120px; display:flex; align-items:center; justify-content:center; background:#0d1324; border-radius:8px; overflow:hidden; width:100%; border:0; cursor:pointer; }
    .media-item img, .media-item video { max-width:100%; max-height:120px; display:block; }
    .row { display:grid; grid-template-columns: 1fr 1fr; gap:12px; }
    h3 { margin:14px 0 8px; }
    .notice { font-size:12px; color:#9ca3af; margin-top:6px; }
    /* Modal */
    .modal-backdrop { position: fixed; inset: 0; background: rgba(0,0,0,.6); display:flex; align-items:center; justify-content:center; z-index: 9999; }
    .modal { width: min(920px, 92vw); max-height: 92vh; overflow: hidden; background: #0f172a; border:1px solid #334155; border-radius: 16px; box-shadow: 0 20px 60px rgba(0,0,0,.45); display:flex; flex-direction:column; }
    .modal-header { display:flex; align-items:center; justify-content:space-between; padding:12px 14px; border-bottom:1px solid #1f2937; }
    .modal-title { font-weight:700; display:flex; gap:8px; align-items:center; }
    .modal-close { background:transparent; border:0; color:#e5e7eb; font-size:18px; cursor:pointer; }
    .modal-body { padding:12px; background:#0b1220; }
    .pm-content { display:flex; align-items:center; justify-content:center; max-height: 64vh; overflow:auto; }
    .pm-content img, .pm-content video { max-width:100%; max-height:60vh; border-radius:12px; }
    .modal-actions { display:flex; gap:10px; align-items:center; padding:12px; border-top:1px solid #1f2937; }
    .badge { background:#22c55e22; border:1px solid #22c55e55; color:#22c55e; padding:2px 8px; border-radius:999px; font-size:12px; }
  </style>
</head>
<body>
<header>
  <div class="brand">PERUQR · Admin</div>
  <div>
    <a class="btn" href="<?= htmlspecialchars(admin_url('qrs_personas/index.php')) ?>">Volver</a>
    <a class="btn muted" href="<?= htmlspecialchars(admin_url('auth/logout.php')) ?>">Salir</a>
  </div>
</header>

<div class="wrap">
  <h2 style="margin-top:0;">Editar QR · Persona — <?= htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8') ?></h2>

  <?php if ($ok): ?><div class="ok"><?= $ok ?></div><?php endif; ?>
  <?php if ($err): ?><div class="err"><?= $err ?></div><?php endif; ?>

  <form class="card" method="post" enctype="multipart/form-data" action="">
    <input type="hidden" name="_action" value="save">
    <div class="grid">
      <div>
        <label for="titulo">Título *</label>
        <input type="text" id="titulo" name="titulo" required value="<?= htmlspecialchars($qr['titulo'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

        <div class="row" style="margin-top:12px;">
          <div>
            <label for="subtitulo">Subtítulo</label>
            <input type="text" id="subtitulo" name="subtitulo" value="<?= htmlspecialchars($qr['subtitulo'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
          </div>
          <div>
            <label for="template">Template *</label>
            <select id="template" name="template" required>
              <?php foreach ($templates_persona as $tpl): ?>
                <option value="<?= $tpl ?>" <?= ($qr['template'] ?? '')===$tpl?'selected':'' ?>><?= $tpl ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div style="margin-top:12px;">
          <label for="descripcion">Descripción</label>
          <textarea id="descripcion" name="descripcion"><?= htmlspecialchars($qr['descripcion'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <div style="margin-top:12px;">
          <label for="slug">Slug (URL amigable, opcional)</label>
          <input type="text" id="slug" name="slug" value="<?= htmlspecialchars($slug_activo, ENT_QUOTES, 'UTF-8') ?>" placeholder="ej: maria-15anos">
          <div class="notice">Si cambias el slug, el anterior se desactivará (historial conservado).</div>
        </div>

        <div style="margin-top:16px;">
          <?= csrf_input(); ?>
          <button class="btn" type="submit">Guardar cambios</button>
          <a class="btn muted" href="<?= htmlspecialchars(admin_url('qrs_personas/index.php')) ?>">Cancelar</a>
        </div>
      </div>

      <div>
        <div class="card">
          <label for="media">Subir más archivos (jpg/png/mp4)</label>
          <input type="file" id="media" name="media[]" multiple accept=".jpg,.jpeg,.png,.mp4">
          <div class="notice">
            Se guardarán como <b><?= htmlspecialchars($codigo) ?>_N.ext</b>. Tamaños máx: imágenes 5MB, videos 100MB.
          </div>
        </div>
      </div>
    </div>
  </form>

  <!-- GALERÍAS SEPARADAS -->
  <div class="card" style="margin-top:16px;">
    <h3>Fotos</h3>
    <?php if ($images): ?>
      <div class="media-grid">
        <?php foreach ($images as $fname): ?>
          <div class="media-item">
            <button 
              type="button" 
              class="thumb open-modal" 
              data-filename="<?= htmlspecialchars($fname, ENT_QUOTES, 'UTF-8') ?>"
              data-src="<?= htmlspecialchars((ROOT_BASE?:'') . '/media/personas/' . $codigo . '/' . $fname) ?>"
              data-kind="image"
              aria-label="Abrir imagen">
              <img src="<?= htmlspecialchars((ROOT_BASE?:'') . '/media/personas/' . $codigo . '/' . $fname) ?>" alt="">
            </button>
            <div style="margin-top:8px; display:flex; gap:8px; align-items:center;">
              <span style="font-size:12px; color:#94a3b8;"><?= htmlspecialchars($fname) ?></span>
              <?php if ($qr['media_principal'] === $fname): ?>
                <span class="notice" style="color:#22c55e;">(Principal)</span>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="notice">No hay fotos aún.</div>
    <?php endif; ?>
  </div>

  <div class="card" style="margin-top:16px;">
    <h3>Videos</h3>
    <?php if ($videos): ?>
      <div class="media-grid">
        <?php foreach ($videos as $fname): ?>
          <div class="media-item">
            <button 
              type="button" 
              class="thumb open-modal" 
              data-filename="<?= htmlspecialchars($fname, ENT_QUOTES, 'UTF-8') ?>"
              data-src="<?= htmlspecialchars((ROOT_BASE?:'') . '/media/personas/' . $codigo . '/' . $fname) ?>"
              data-kind="video"
              aria-label="Abrir video">
              <video src="<?= htmlspecialchars((ROOT_BASE?:'') . '/media/personas/' . $codigo . '/' . $fname) ?>" muted></video>
            </button>
            <div style="margin-top:8px; display:flex; gap:8px; align-items:center;">
              <span style="font-size:12px; color:#94a3b8;"><?= htmlspecialchars($fname) ?></span>
              <?php if ($qr['media_principal'] === $fname): ?>
                <span class="notice" style="color:#22c55e;">(Principal)</span>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="notice">No hay videos aún.</div>
    <?php endif; ?>
  </div>
</div>

<!-- MODAL PREVIEW -->
<div id="previewModal" class="modal-backdrop" style="display:none;">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">
        <span id="pm-kind">Imagen</span> —
        <code id="pm-filename" style="font-size:12px;"></code>
        <?php if ($qr['media_principal']): ?>
          <span id="pm-principal-badge" class="badge" style="display:none;">Principal</span>
        <?php endif; ?>
      </div>
      <button type="button" class="modal-close" id="pm-close" aria-label="Cerrar">✕</button>
    </div>
    <div class="modal-body">
      <div id="pm-content" class="pm-content"></div>
    </div>
    <div class="modal-actions">
      <!-- Establecer principal -->
      <form id="pm-setprincipal" method="post" action="" style="margin:0;">
        <?= csrf_input(); ?>
        <input type="hidden" name="_action" value="save">
        <!-- Conservamos valores actuales para no romper validaciones -->
        <input type="hidden" name="titulo" value="<?= htmlspecialchars($qr['titulo'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="subtitulo" value="<?= htmlspecialchars($qr['subtitulo'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="descripcion" value="<?= htmlspecialchars($qr['descripcion'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="template" value="<?= htmlspecialchars($qr['template'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="slug" value="<?= htmlspecialchars($slug_activo, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="media_principal" id="pm-media-principal" value="">
        <button type="submit" class="btn" id="pm-btn-principal">Establecer como principal</button>
      </form>

      <span style="flex:1;"></span>

      <!-- Eliminar -->
      <form id="pm-delete" method="post" action="" onsubmit="return confirm('¿Eliminar este archivo? No se puede deshacer.');" style="margin:0;">
        <?= csrf_input(); ?>
        <input type="hidden" name="_action" value="delete_media">
        <input type="hidden" name="filename" id="pm-delete-filename" value="">
        <button type="submit" class="btn danger">Eliminar</button>
      </form>
    </div>
  </div>
</div>

<script>
(function(){
  const modal = document.getElementById('previewModal');
  const pmClose = document.getElementById('pm-close');
  const pmContent = document.getElementById('pm-content');
  const pmFilename = document.getElementById('pm-filename');
  const pmKind = document.getElementById('pm-kind');
  const pmPrincipalBadge = document.getElementById('pm-principal-badge');
  const pmMediaPrincipal = document.getElementById('pm-media-principal');
  const pmDeleteFilename = document.getElementById('pm-delete-filename');
  const triggers = document.querySelectorAll('.open-modal');
  const currentPrincipal = <?= json_encode($qr['media_principal'] ?? null) ?>;

  function openModal({src, filename, kind}) {
    pmContent.innerHTML = '';
    pmFilename.textContent = filename;
    pmKind.textContent = (kind === 'video') ? 'Video' : 'Imagen';
    pmMediaPrincipal.value = filename;
    pmDeleteFilename.value = filename;

    if (pmPrincipalBadge) {
      pmPrincipalBadge.style.display = (currentPrincipal === filename) ? 'inline-block' : 'none';
    }

    if (kind === 'video') {
      const v = document.createElement('video');
      v.src = src;
      v.controls = true;
      v.autoplay = false;
      v.style.maxWidth = '100%';
      pmContent.appendChild(v);
    } else {
      const img = document.createElement('img');
      img.src = src;
      pmContent.appendChild(img);
    }
    modal.style.display = 'flex';
  }

  function closeModal() {
    modal.style.display = 'none';
    pmContent.innerHTML = '';
  }

  triggers.forEach(b => {
    b.addEventListener('click', () => {
      openModal({
        src: b.getAttribute('data-src'),
        filename: b.getAttribute('data-filename'),
        kind: b.getAttribute('data-kind')
      });
    });
  });

  pmClose.addEventListener('click', closeModal);
  modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
  });
})();
</script>
</body>
</html>
