/**
 * VoltKart - Swipeable / Clickable 5-Angle Product Gallery Slider + Zoom Lightbox
 */
(() => {
  const viewport = document.getElementById('productSlider');
  const track = document.getElementById('sliderTrack');
  const thumbs = Array.from(document.querySelectorAll('#thumbStrip .thumb-btn'));
  const prevBtn = document.getElementById('sliderPrev');
  const nextBtn = document.getElementById('sliderNext');
  const counter = document.getElementById('sliderCounter');
  if (!viewport || !track) return;

  const slides = Array.from(track.querySelectorAll('.slider-slide'));
  const total = slides.length;
  let index = 0;

  function goTo(i) {
    index = (i + total) % total;
    track.style.transform = `translateX(-${index * 100}%)`;
    if (counter) counter.textContent = `${index + 1} / ${total}`;
    thumbs.forEach((btn, idx) => btn.classList.toggle('active', idx === index));
  }

  prevBtn?.addEventListener('click', (e) => { e.stopPropagation(); goTo(index - 1); });
  nextBtn?.addEventListener('click', (e) => { e.stopPropagation(); goTo(index + 1); });
  thumbs.forEach((btn) => btn.addEventListener('click', () => goTo(Number(btn.dataset.slide) || 0)));

  // Keyboard navigation
  viewport.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowLeft') goTo(index - 1);
    if (e.key === 'ArrowRight') goTo(index + 1);
  });

  // Touch swipe support
  let startX = 0;
  let dragging = false;
  viewport.addEventListener('touchstart', (e) => {
    startX = e.touches[0].clientX;
    dragging = true;
  }, { passive: true });
  viewport.addEventListener('touchend', (e) => {
    if (!dragging) return;
    dragging = false;
    const dx = e.changedTouches[0].clientX - startX;
    if (Math.abs(dx) > 40) goTo(dx < 0 ? index + 1 : index - 1);
  }, { passive: true });

  // Lightbox Zoom
  const lb = document.getElementById('imageLightbox');
  const lbImg = document.getElementById('lightboxImg');
  const lbCap = document.getElementById('lightboxCaption');
  const lbClose = document.getElementById('lightboxClose');

  slides.forEach((slide) => {
    slide.addEventListener('click', () => {
      if (!lb || !lbImg) return;
      lbImg.src = slide.dataset.zoomSrc;
      lbImg.alt = slide.dataset.zoomLabel || '';
      if (lbCap) lbCap.textContent = slide.dataset.zoomLabel || '';
      lb.hidden = false;
    });
  });

  function closeLb() {
    if (lb) lb.hidden = true;
  }
  lbClose?.addEventListener('click', closeLb);
  lb?.addEventListener('click', (e) => { if (e.target === lb) closeLb(); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeLb(); });

  // Quantity stepper on PDP
  const qtyInput = document.getElementById('pdpQty');
  document.getElementById('qtyMinus')?.addEventListener('click', () => {
    if (!qtyInput) return;
    qtyInput.value = String(Math.max(1, Number(qtyInput.value) - 1));
  });
  document.getElementById('qtyPlus')?.addEventListener('click', () => {
    if (!qtyInput) return;
    const max = Number(qtyInput.max) || 50;
    qtyInput.value = String(Math.min(max, Number(qtyInput.value) + 1));
  });
})();
