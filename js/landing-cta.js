(function () {
  // datos configurados por PHP en la página
  const cfg = (window.PERUQR || {});
  const landingUrl = cfg.landingUrl || window.location.href.split('#')[0].split('?')[0];
  const titulo = cfg.titulo || 'Mi recuerdo en PerúQR';

  // WhatsApp
  const waBtn = document.getElementById('ctaWhatsApp');
  if (waBtn) {
    const textoWA = `🎃 ${titulo}\nMira este recuerdo: ${landingUrl}`;
    const waLink = `https://wa.me/?text=${encodeURIComponent(textoWA)}`;
    waBtn.href = waLink;
  }

  // Compartir
  const shareBtn = document.getElementById('ctaShare');
  if (shareBtn) {
    shareBtn.addEventListener('click', async () => {
      const data = { title: 'PerúQR', text: `Mira este recuerdo: ${titulo}`, url: landingUrl };
      if (navigator.share) {
        try { await navigator.share(data); } catch {}
      } else {
        await navigator.clipboard.writeText(landingUrl);
        shareBtn.textContent = '✅ Enlace copiado';
        setTimeout(() => (shareBtn.textContent = '🔗 Compartir'), 1400);
      }
    });
  }

  // Copiar
  const copyBtn = document.getElementById('ctaCopy');
  if (copyBtn) {
    copyBtn.addEventListener('click', async () => {
      await navigator.clipboard.writeText(landingUrl);
      copyBtn.textContent = '✅ Copiado';
      setTimeout(() => (copyBtn.textContent = '📋 Copiar enlace'), 1400);
    });
  }
})();