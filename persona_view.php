
<?php
// persona_view.php (landing Personas con themes dinámicos)

// Variables que ya deberías tener desde el router público:
// $qr, $images, $videos, $media_base_url, $template, $page, $principal

// 1) Theme dinámico (ej. 'halloween', luego 'navidad', etc.)
$template = $qr['template'] ?: 'halloween';
$templateBaseUrl = (ROOT_BASE ?: '') . '/themes/' . $template;
$templateCssUrl  = $templateBaseUrl . '/css/theme.css';

// 2) Media principal (dinámico)
$principalFile = $principal ?: ($images[0] ?? $videos[0] ?? null);
$principalSrc  = $principalFile ? ($media_base_url . $principalFile) : null;
$isVideoPrincipal = $principalFile ? (bool)preg_match('/\.mp4$/i', $principalFile) : false;

// 3) Accesibilidad y textos
$pageTitle   = $qr['titulo'] ?: 'PeruQR';
$pageSub     = $qr['subtitulo'] ?: '';
$pageDesc    = $qr['descripcion'] ?: '';
$altPrincipal= $pageTitle;

// 4) Assets del theme (Halloween ahora)
$themeBgHeader   = $templateBaseUrl . '/bg_header.png';
$themeLogoEvento = $templateBaseUrl . '/halloween_2025.png';

// Decor opcional para el HERO (marco o calabazas a la derecha)
$heroDecorEnabled = true;  // pon en false si no quieres decor en el hero
$heroDecorSrc     = $templateBaseUrl . '/decor_hero.png';
$theme_assets = $templateBaseUrl . '/img'; // p.ej. /themes/halloween/img

?>
<?php
// Código QR recibido en la URL (slug o código)
$codigo = $qr['codigo_qr']; // ya lo tienes cargado antes en tu router público

// Carpeta donde guardas los archivos
$mediaFolder = __DIR__ . "/media/personas/" . $codigo . "/";

// URL base para mostrar archivos
$media_base_url = (ROOT_BASE ?: '') . "/media/personas/" . $codigo . "/";
// Inicializamos arrays
$images = [];
$videos = [];
$principal = null;

// Si existe carpeta de media
if (is_dir($mediaFolder)) {
    $files = glob($mediaFolder . "*.*");

    foreach ($files as $file) {
        $basename = basename($file);
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

        // Clasificamos según extensión
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $images[] = $basename;
        } elseif (in_array($ext, ['mp4', 'mov', 'm4v', 'webm'])) {
            $videos[] = $basename;
        }
    }
}

// Elegimos media principal
if (!empty($qr['media_principal'])) {
    $principal = $qr['media_principal']; // viene de la BD
} elseif (!empty($images)) {
    $principal = $images[0];
} elseif (!empty($videos)) {
    $principal = $videos[0];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title><?= htmlspecialchars($pageTitle) ?> · PeruQR</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php if (!empty($page['canonical'])): ?>
    <link rel="canonical" href="<?= htmlspecialchars($page['canonical']) ?>">
  <?php endif; ?>
  <?php if ($pageSub || $pageDesc): ?>
    <meta name="description" content="<?= htmlspecialchars($pageSub ?: $pageDesc) ?>">
  <?php endif; ?>

  <!-- OG/Twitter básicos (opcional) -->
  <?php
    $ogImage = null;
    if (!$isVideoPrincipal && $principalSrc) $ogImage = $principalSrc;
  ?>
  <?php if ($ogImage): ?><meta property="og:image" content="<?= htmlspecialchars($ogImage) ?>"><?php endif; ?>

  <!-- ✅ CSS del theme dinámico -->
  <link rel="stylesheet" href="<?= htmlspecialchars($templateCssUrl) ?>">
  <script src="js/landing-modal.js" defer></script>


  <script>
  window.PERUQR = {
    landingUrl: <?= json_encode((ROOT_BASE ?: '') . '/' . ($qr['slug'] ?: $qr['codigo_qr']) . '/') ?>,
    titulo: <?= json_encode($qr['titulo'] ?: 'Mi recuerdo en PerúQR') ?>
  };
</script>
<script src="<?= (ROOT_BASE ?: '') ?>/themes/halloween/js/landing-cta.js" defer></script>
<script src="js/landing-cta.js" defer></script>
</head>
<body>
<script>
(function(){
  const landingUrl = <?= json_encode((ROOT_BASE ?: '') . '/' . ($qr['slug'] ?: $qr['codigo_qr']) . '/') ?>;
  const titulo = <?= json_encode($qr['titulo'] ?: 'Mi recuerdo en PerúQR') ?>;
  // ... resto del CTA (WhatsApp / Share / Copiar)
})();
</script>
  <!-- NAV (sin cambios) -->
  <nav>
    <img class="logo" src="<?= htmlspecialchars((ROOT_BASE ?: '') . '/img/logo.png') ?>" alt="Logo peruqr">
  </nav>

  <!-- HERO -->
  <header class="hero">
    <!-- Fondo del theme -->
    <img class="hero__bg" src="<?= htmlspecialchars($themeBgHeader) ?>" alt="Fondo del tema">
    <h1 hidden><?= htmlspecialchars($pageTitle) ?></h1>   
    <div class="hero__content">
      <!-- Logo/sticker del evento (Halloween 2025) -->
      <img class="hero__logo-evento" src="<?= htmlspecialchars($themeLogoEvento) ?>" alt="Halloween 2025">

      <!-- Media principal (imagen o video del QR) -->
      <?php if ($principalSrc): ?>
        <?php if ($isVideoPrincipal): ?>
          <video class="hero__media" src="<?= htmlspecialchars($principalSrc) ?>" controls playsinline></video>
        <?php else: ?>
          <img class="hero__media" src="<?= htmlspecialchars($principalSrc) ?>" alt="<?= htmlspecialchars($altPrincipal) ?>">
        <?php endif; ?>
      <?php else: ?>
        <div class="hero__media hero__media--placeholder">Aún no hay contenido</div>
      <?php endif; ?>

      <!-- Decor opcional (marco/calabazas a la derecha) -->
      <?php if ($heroDecorEnabled): ?>
        <img class="hero__decor" src="<?= htmlspecialchars($heroDecorSrc) ?>" alt="" aria-hidden="true">
      <?php endif; ?>
    </div>
  </header>

  <!-- DETALLES (tu copy corto debajo del hero) -->
<!-- DETALLES -->
<<section id="detalles">
  <div class="contenido">
    <h2><?= htmlspecialchars($qr['titulo'] ?? '') ?></h2>
    <p><?= nl2br(htmlspecialchars($qr['subtitulo'] ?: ($qr['descripcion'] ?? ''))) ?></p>
  </div>

  <img
    class="personaje personaje-left"
    src="<?= $theme_assets ?>/personaje_detalles.png"
    alt=""
    loading="lazy">
</section>

  <!-- A partir de aquí seguimos con FOTOS y luego VIDEOS en los siguientes pasos -->
  <!-- ... -->

<!-- FOTOS -->
<!-- FOTOS -->
<section id="fotos">
  <div class="fotos_content">
    <h2>Fotos</h2>
    <div class="fotos_container">
      <?php foreach ($images as $img):
        $src = $media_base_url . $img;
        $alt = $qr['titulo'] ?: 'Foto PeruQR';
      ?>
        <button class="foto_item" data-type="image" data-src="<?= htmlspecialchars($src) ?>" data-alt="<?= htmlspecialchars($alt) ?>">
          <img src="<?= htmlspecialchars($src) ?>" alt="<?= htmlspecialchars($alt) ?>" loading="lazy">
        </button>
      <?php endforeach; ?>
    </div>
  </div>

  <img
    class="personaje <?= ($qr['fotos_side'] ?? 'right') === 'left' ? 'personaje-left' : 'personaje-right' ?>"
    src="<?= $theme_assets ?>/personaje_fotos.png"
    alt=""
    loading="lazy">
</section>





<section id="videos">
  <div class="videos_content">
    <h2>Videos</h2>
    <div class="videos_container">
      <?php foreach ($videos as $vid):
        $src = $media_base_url . $vid;
        $alt = $qr['titulo'] ?: 'Video PeruQR';
      ?>
        <button class="video_item" data-type="video" data-src="<?= htmlspecialchars($src) ?>" data-alt="<?= htmlspecialchars($alt) ?>">
          <video src="<?= htmlspecialchars($src) ?>#t=0.1" preload="metadata" muted playsinline></video>
        </button>
      <?php endforeach; ?>
    </div>
  </div>

  <img
    class="personaje <?= ($qr['videos_side'] ?? 'right') === 'left' ? 'personaje-left' : 'personaje-right' ?>"
    src="<?= $theme_assets ?>/personaje_videos.png"
    alt=""
    loading="lazy">
</section>

<!-- CTA -->
<section id="cta" class="cta">
  <div class="cta__wrap">
    <h2 class="cta__title">¿Te gustó este recuerdo?</h2>
    <p class="cta__subtitle">Déjale un saludo o compártelo con tu familia 🧡</p>

    <div class="cta__actions">
      <a id="ctaWhatsApp" class="cta__btn cta__btn--wa" href="#" target="_blank" rel="noopener">
        💬 Enviar saludo
      </a>
      <button id="ctaShare" class="cta__btn cta__btn--share" type="button">
        🔗 Compartir
      </button>
      <button id="ctaCopy" class="cta__btn cta__btn--copy" type="button">
        📋 Copiar enlace
      </button>
    </div>
  </div>
</section>



<!------------------------------------------------------------------------------------>
<!------------------------------------------------------------------------------------>
<!------------------------------------------------------------------------------------>
<!------------------------------------------------------------------------------------>

<!-- MODAL -->
<div id="mediaModal" class="modal-backdrop">
  
  <div class="modal-content-wrapper">

    <div class="modal-content"></div>

    <div class="modal-actions">
      <button id="modalDownload" class="modal-btn">⬇️ Descargar</button>
      <button id="modalShare" class="modal-btn">🔗 Compartir</button>
    </div>

    <span class="modal-close">&times;</span>

  </div>
</div>


</body>
</html>