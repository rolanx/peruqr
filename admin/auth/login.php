<?php
require_once __DIR__ . '/../helpers/config.php';
require_once __DIR__ . '/../helpers/db.php';
require_once __DIR__ . '/../helpers/csrf.php';
require_once __DIR__ . '/../helpers/validators.php';
require_once __DIR__ . '/../helpers/url.php';

// Si ya está logueado, al dashboard
if (!empty($_SESSION['admin_id'])) {
  header('Location: ' . admin_url('dashboard.php'));
  exit;
}

$err = '';
// Control simple de intentos (en sesión)
$_SESSION['login_attempts'] = $_SESSION['login_attempts'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = clean($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!csrf_verify()) {
        $err = 'Solicitud inválida. Refresca la página e inténtalo otra vez.';
    } elseif (!is_email($correo) || $password === '') {
        $err = 'Completa tus credenciales correctamente.';
    } else {
        try {
            $stmt = db()->prepare("SELECT id, correo, password_hash, nombre, estado FROM admin_usuarios WHERE correo = ? LIMIT 1");
            $stmt->execute([$correo]);
            $user = $stmt->fetch();

            if (!$user || $user['estado'] !== 'activo' || !password_verify($password, $user['password_hash'])) {
                $_SESSION['login_attempts']++;
                $err = 'Correo o contraseña incorrectos.';
            } else {
                // Reset intentos
                $_SESSION['login_attempts'] = 0;

                // Actualiza last_login_at
                $upd = db()->prepare("UPDATE admin_usuarios SET last_login_at = NOW() WHERE id = ?");
                $upd->execute([$user['id']]);

                // Set sesión
                $_SESSION['admin_id'] = (int)$user['id'];
                $_SESSION['admin_nombre'] = $user['nombre'];
                $_SESSION['admin_correo'] = $user['correo'];

                header('Location: ' . admin_url('dashboard.php'));
                exit;
            }
        } catch (Throwable $e) {
            $err = 'Error interno: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        }
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>PERUQR · Admin Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    :root { font-family: system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial; }
    body { background:#0f172a; color:#e5e7eb; display:flex; min-height:100dvh; align-items:center; justify-content:center; margin:0; }
    .card { background:#111827; padding:28px; border-radius:16px; width:min(380px, 92vw); box-shadow:0 10px 30px rgba(0,0,0,.35); }
    h1 { margin:0 0 10px; font-size:22px; }
    p.muted { color:#9ca3af; margin:0 0 18px; font-size:14px; }
    .field { margin-bottom:12px; }
    label { display:block; font-size:13px; color:#cbd5e1; margin-bottom:6px; }
    input[type=email], input[type=password] {
      width:100%; padding:12px 14px; border-radius:10px; border:1px solid #374151; background:#0b1220; color:#e5e7eb;
    }
    .btn { width:100%; padding:12px 14px; border-radius:10px; border:0; background:#16a34a; color:white; font-weight:600; cursor:pointer; }
    .btn:disabled { opacity:.6; cursor:not-allowed; }
    .err { background:#7f1d1d; color:#fecaca; padding:10px 12px; border-radius:10px; margin-bottom:12px; font-size:14px; }
    .meta { display:flex; justify-content:space-between; align-items:center; font-size:12px; color:#94a3b8; margin-top:8px; }
    a { color:#38bdf8; text-decoration:none; }
  </style>
</head>
<body>
  <form class="card" method="post" action="">
    <h1>PERUQR · Admin</h1>
    <p class="muted">Ingresa tus credenciales para continuar.</p>

    <?php if ($err): ?>
      <div class="err"><?= $err ?></div>
    <?php endif; ?>

    <div class="field">
      <label for="correo">Correo</label>
      <input type="email" id="correo" name="correo" required autocomplete="username" autofocus>
    </div>

    <div class="field">
      <label for="password">Contraseña</label>
      <input type="password" id="password" name="password" required autocomplete="current-password">
    </div>

    <?= csrf_input(); ?>

    <button class="btn" type="submit">Ingresar</button>

    <div class="meta">
      <span>Intentos: <?= (int)$_SESSION['login_attempts'] ?></span>
      <a href="#">¿Olvidaste tu contraseña?</a>
    </div>
  </form>
</body>
</html>