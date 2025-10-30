(function(){
  const modal = document.getElementById("mediaModal");
  const modalContent = modal.querySelector(".modal-content");
  const closeBtn = modal.querySelector(".modal-close");
  const btnDownload = document.getElementById("modalDownload");
  const btnShare = document.getElementById("modalShare");

  let currentSrc = "";
  let currentType = "";

  function openModal(type, src, alt) {
    currentSrc = src;
    currentType = type;

    modalContent.innerHTML = "";

    if (type === "video") {
      modalContent.innerHTML = `
        <video src="${src}" controls autoplay playsinline></video>
      `;
    } else {
      modalContent.innerHTML = `
        <img src="${src}" alt="${alt || ''}">
      `;
    }

    modal.classList.add("show");
    document.body.style.overflow = "hidden";
  }

  function closeModal() {
    modal.classList.remove("show");
    modalContent.innerHTML = "";
    currentSrc = "";
    document.body.style.overflow = "";
  }

  closeBtn.onclick = closeModal;
  modal.onclick = (e) => { if (e.target === modal) closeModal(); };
  document.addEventListener("keydown", (e) => { if (e.key === "Escape") closeModal(); });

  document.addEventListener("click", (e) => {
    const btn = e.target.closest(".foto_item, .video_item");
    if (!btn) return;
    const type = btn.dataset.type;
    const src = btn.dataset.src;
    const alt = btn.dataset.alt || "";
    openModal(type, src, alt);
  });

  // Descargar
  btnDownload.onclick = () => {
    if (!currentSrc) return;
    const a = document.createElement("a");
    a.href = currentSrc;
    a.download = "recuerdo_peruqr";
    document.body.appendChild(a);
    a.click();
    a.remove();
  };

  // Compartir
  btnShare.onclick = async () => {
    if (!currentSrc) return;

    const shareData = {
      title: "Mira este recuerdo 💖",
      text: "Escané este QR y mira este bonito recuerdo 🎃✨",
      url: currentSrc
    };

    if (navigator.share) {
      try {
        await navigator.share(shareData);
      } catch(err){}
    } else {
      navigator.clipboard.writeText(currentSrc);
      alert("🔗 Enlace copiado para compartir");
    }
  };

})();