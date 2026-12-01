(() => {
  'use strict';

  const cfg = window.AK_CONFIG || {};
  if (!cfg.lightboxEnabled) return;

  const contentRoot = document.querySelector('.ak-entry-content');
  if (!contentRoot) return;

  const isImageHref = (href) => /\.(?:jpe?g|png|gif|webp|avif|svg)(?:\?.*)?$/i.test(href || '');

  const candidates = Array.from(contentRoot.querySelectorAll('img')).filter((img) => {
    if (img.closest('.fat-maika-container, .wp-block-social-links, [data-no-lightbox]')) return false;
    if (img.classList.contains('emoji') || img.classList.contains('avatar')) return false;
    const anchor = img.closest('a');
    if (anchor && anchor.getAttribute('href') && !isImageHref(anchor.getAttribute('href'))) {
      return false;
    }
    return true;
  });

  if (candidates.length === 0) return;

  const overlay = document.getElementById('ak-lightbox');
  const stageImg = document.getElementById('ak-lightbox-img');
  const counterEl = document.getElementById('ak-lightbox-counter');
  const captionEl = document.getElementById('ak-lightbox-caption');
  const prevBtn = document.getElementById('ak-lightbox-prev');
  const nextBtn = document.getElementById('ak-lightbox-next');
  const closeBtn = document.getElementById('ak-lightbox-close');

  if (!overlay || !stageImg || !counterEl || !captionEl) return;

  const items = candidates.map((img, idx) => {
    img.setAttribute('data-ak-lightbox', String(idx));
    const anchor = img.closest('a');
    const src = (anchor && isImageHref(anchor.getAttribute('href')))
      ? anchor.href
      : (img.dataset.fullUrl || img.currentSrc || img.src);
    const fig = img.closest('figure');
    const figcap = fig ? fig.querySelector('figcaption') : null;
    const caption = (figcap && figcap.textContent.trim()) || img.getAttribute('alt') || '';
    return { src, caption, trigger: anchor || img };
  });

  let activeIdx = 0;

  function formatIndex(n) {
    return String(n + 1).padStart(2, '0');
  }

  function showSlide(index) {
    activeIdx = (index + items.length) % items.length;
    const item = items[activeIdx];
    stageImg.src = item.src;
    stageImg.alt = item.caption || `Image ${activeIdx + 1}`;
    counterEl.textContent = `${formatIndex(activeIdx)} / ${String(items.length).padStart(2, '0')}`;
    captionEl.textContent = item.caption;
    if (prevBtn) prevBtn.hidden = items.length <= 1;
    if (nextBtn) nextBtn.hidden = items.length <= 1;
  }

  function openLightbox(index) {
    showSlide(index);
    overlay.hidden = false;
    document.body.style.overflow = 'hidden';
    if (closeBtn) closeBtn.focus();
  }

  function closeLightbox() {
    overlay.hidden = true;
    stageImg.src = '';
    document.body.style.overflow = '';
  }

  items.forEach((item, idx) => {
    item.trigger.addEventListener('click', (e) => {
      e.preventDefault();
      openLightbox(idx);
    });
  });

  if (prevBtn) prevBtn.addEventListener('click', () => showSlide(activeIdx - 1));
  if (nextBtn) nextBtn.addEventListener('click', () => showSlide(activeIdx + 1));
  if (closeBtn) closeBtn.addEventListener('click', closeLightbox);

  overlay.addEventListener('click', (e) => {
    if (e.target === overlay || e.target.classList.contains('ak-lightbox-stage')) {
      closeLightbox();
    }
  });

  document.addEventListener('keydown', (e) => {
    if (overlay.hidden) return;
    if (e.key === 'Escape') {
      closeLightbox();
    } else if (e.key === 'ArrowLeft') {
      showSlide(activeIdx - 1);
    } else if (e.key === 'ArrowRight') {
      showSlide(activeIdx + 1);
    }
  });
})();
