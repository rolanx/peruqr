<?php
require_once __DIR__ . '/../auth/middleware.php';
require_admin_login();

require_once __DIR__ . '/../helpers/config.php';
require_once __DIR__ . '/../helpers/db.php';
require_once __DIR__ . '/../helpers/csrf.php';
require_once __DIR__ . '/../helpers/qr.php';
require_once __DIR__ . '/../helpers/url.php'; 

// ------------------- Acciones: PNG QR y Descarga -------------------
$action = $_GET['action'] ?? null;
if ($action === 'qr_png' || $action === 'download_qr') {
    $codigo = strtoupper(trim($_GET['codigo'] ?? ''));
    if ($codigo !== '' && preg_match('/^[A-Z0-9]{6}$/', $codigo)) {
        // Construye URL pública a la que debe apuntar el QR (persona)
        $url = public_url_for_code($codigo, 'persona');

        if ($action === 'download_qr') {
            $filename = $codigo . '_QR.png';
            if (!headers_sent()) {
                header('Content-Type: image/png');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            }
            echo_qr_png($url, 8, 1); // tamaño un poco mayor para impresión
            exit;
        } else {
            // miniatura inline
            echo_qr_png($url, 4, 1);
            exit;
        }
    } else {
        http_response_code(400);
        echo 'Codigo inválido';
        exit;
    }
}

// ------------------- Filtros de listado -------------------
$txt = trim($_GET['q'] ?? '');
$template = trim($_GET['template'] ?? '');
$estado = trim($_GET['estado'] ?? '');

$where = [];
$params = [];

if ($txt !== '') {
    $where[] = "(codigo_qr LIKE ? OR titulo LIKE ?)";
    $params[] = '%' . $txt . '%';
    $params[] = '%' . $txt . '%';
}
if ($template !== '') {
    $where[] = "template = ?";
    $params[] = $template;
}
if ($estado !== '') {
    $where[] = "estado = ?";
    $params[] = $estado;
}

$sql = "SELECT codigo_qr, titulo, template, estado, updated_at FROM qrs_personas";
if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY updated_at DESC LIMIT 100"; // simple para v1

$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$templates_persona = ['halloween','romantico','navidad'];
$estados = ['activo','borrador','suspendido'];

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>PERUQR · QRs Personas</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    :root { font-family: system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial; }
    body { background:#0b1220; color:#e5e7eb; margin:0; }
    header { display:flex; justify-content:space-between; align-items:center; padding:16px 22px; background:#0f172a; position:sticky; top:0; }
    .brand { font-weight:700; }
    .wrap { max-width:1200px; margin:22px auto; padding:0 16px; }
    a.btn { display:inline-block; background:#2563eb; color:#fff; padding:10px 14px; border-radius:10px; text-decoration:none; font-weight:600; }
    a.btn.secondary { background:#16a34a; }
    .toolbar { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:14px; }
    input, select { background:#0b1220; color:#e5e7eb; border:1px solid #334155; border-radius:10px; padding:10px 12px; }
    table { width:100%; border-collapse: collapse; background:#0d1324; border-radius:12px; overflow:hidden; }
    th, td { padding:12px 10px; border-bottom:1px solid #1f2937; font-size:14px; vertical-align: middle; }
    th { text-align:left; color:#93c5fd; background:#0f172a; position:sticky; top:0px; }
    tr:hover td { background:#0f172a; }
    .qr { width:80px; height:80px; background:#0b1220; display:flex; align-items:center; justify-content:center; border:1px solid #334155; border-radius:8px; }
    .actions a { margin-right:10px; }
    .muted { color:#9ca3af; font-size:12px; }
  </style>
</head>
<body>
<header>
  <div class="brand">PERUQR · Admin</div>
  <div>
  <a class="btn" href="<?= htmlspecialchars(admin_url('dashboard.php')) ?>">Dashboard</a>
    <a class="btn" href="<?= htmlspecialchars(admin_url('auth/logout.php')) ?>" style="background:#334155;">Salir</a>
  </div>
</header>

<div class="wrap">
  <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
    <h2 style="margin:0;">QRs · Personas</h2>
    <div>
    <a class="btn secondary" href="<?= htmlspecialchars(admin_url('qrs_personas/create.php')) ?>">➕ Crear QR Persona</a>
    </div>
  </div>

  <form class="toolbar" method="get" action="">
    <input type="text" name="q" placeholder="Buscar por código o título" value="<?= htmlspecialchars($txt, ENT_QUOTES, 'UTF-8') ?>">
    <select name="template">
      <option value="">Template (todos)</option>
      <?php foreach ($templates_persona as $tpl): ?>
        <option value="<?= $tpl ?>" <?= $template===$tpl?'selected':'' ?>><?= $tpl ?></option>
      <?php endforeach; ?>
    </select>
    <select name="estado">
      <option value="">Estado (todos)</option>
      <?php foreach ($estados as $st): ?>
        <option value="<?= $st ?>" <?= $estado===$st?'selected':'' ?>><?= $st ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Filtrar</button>
  </form>

  <div class="muted" style="margin-bottom:8px;">Mostrando hasta 100 resultados (ordenado por última actualización)</div>

  <table>
    <thead>
      <tr>
        <th>QR</th>
        <th>Código</th>
        <th>Título</th>
        <th>Template</th>
        <th>Estado</th>
        <th>Actualizado</th>
        <th>Acciones</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="7" class="muted" style="text-align:center; padding:20px;">Sin resultados</td></tr>
      <?php else: foreach ($rows as $r): ?>
        <tr>
          <td>
            <div class="qr">
            <?php require_once __DIR__ . '/../helpers/url.php'; ?>  <!-- si aún no lo tienes en este archivo -->
              <img 
                src="<?= htmlspecialchars(admin_url('qrs_personas/index.php?action=qr_png&codigo=' . urlencode($r['codigo_qr']))) ?>" 
                alt="QR" 
                width="80" 
                height="80" 
                loading="lazy"
              >
            </div>
          </td>
          <td><?= htmlspecialchars($r['codigo_qr'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($r['titulo'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($r['template'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($r['estado'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($r['updated_at'], ENT_QUOTES, 'UTF-8') ?></td>
          <td class="actions">
          <a class="btn" 
              style="background:#10b981;" 
              href="<?= htmlspecialchars(admin_url('qrs_personas/index.php?action=download_qr&codigo=' . urlencode($r['codigo_qr']))) ?>">
              Descargar PNG
            </a>
            <a class="btn" 
              style="background:#64748b;" 
              href="<?= htmlspecialchars(admin_url('qrs_personas/edit.php?codigo=' . urlencode($r['codigo_qr']))) ?>">
              Editar
            </a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
</body>
</html>