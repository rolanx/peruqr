<?php
require_once __DIR__ . '/auth/middleware.php';
require_admin_login();
require_once __DIR__ . '/helpers/db.php';
require_once __DIR__ . '/helpers/url.php';

// Puedes traer contadores simples si quieres
$tot_qr = db()->query("SELECT COUNT(*) c FROM qrs_personas")->fetch()['c'] ?? 0;
$tot_neg = db()->query("SELECT COUNT(*) c FROM negocios")->fetch()['c'] ?? 0;

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>PERUQR · Dashboard</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    :root { font-family: system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial; }
    body { background:#0b1220; color:#e5e7eb; margin:0; }
    header { display:flex; justify-content:space-between; align-items:center; padding:16px 22px; background:#0f172a; position:sticky; top:0; }
    .brand { font-weight:700; }
    .wrap { max-width:1100px; margin:22px auto; padding:0 16px; }
    .grid { display:grid; gap:16px; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); }
    .card { background:#111827; padding:18px; border-radius:14px; box-shadow:0 10px 25px rgba(0,0,0,.25); }
    .kpi { font-size:32px; font-weight:800; margin:6px 0 0; }
    a.btn { display:inline-block; background:#2563eb; color:#fff; padding:10px 14px; border-radius:10px; text-decoration:none; font-weight:600; }
    a.btn.outline { background:transparent; border:1px solid #334155; }
  </style>
</head>
<body>
  <header>
    <div class="brand">PERUQR · Admin</div>
    <div>Hola, <?= htmlspecialchars($_SESSION['admin_nombre'] ?? 'Admin', ENT_QUOTES, 'UTF-8') ?> |
    <a class="btn" href="<?= htmlspecialchars(admin_url('auth/logout.php')) ?>" style="background:#334155;">Salir</a>
    </div>
  </header>

  <div class="wrap">
    <div class="grid">
      <div class="card">
        <div>QRs Personas</div>
        <div class="kpi"><?= (int)$tot_qr ?></div>
      </div>
      <div class="card">
        <div>Negocios</div>
        <div class="kpi"><?= (int)$tot_neg ?></div>
      </div>
    </div>

    <div style="margin-top:18px;">
    <a class="btn secondary" href="<?= htmlspecialchars(admin_url('qrs_personas/create.php')) ?>">➕ Crear QR Persona</a>
      <a class="btn" href="#" style="background:#16a34a;">➕ Crear Negocio</a>
    </div>
  </div>
</body>
</html>