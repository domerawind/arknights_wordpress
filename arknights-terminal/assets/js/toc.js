(() => {
  'use strict';

  const cfg = window.AK_CONFIG || {};
  if (!cfg.tocEnabled) return;

  const layout = document.getElementById('ak-single-layout');
  const contentRoot = document.querySelector('.ak-entry-content');
  const rail = document.getElementById('ak-toc-rail');
  const desktopList = document.getElementById('ak-toc-list');
  const mobileBox = document.getElementById('ak-mobile-toc');
  const mobileList = document.getElementById('ak-mobile-toc-list');

  if (!layout || !contentRoot) return;

  const headings = Array.from(contentRoot.querySelectorAll('h2, h3, h4')).filter((h) => h.textContent.trim().length > 0);

  if (headings.length < 2) {
    if (rail) rail.hidden = true;
    if (mobileBox) mobileBox.hidden = true;
    layout.classList.add('ak-single-layout--no-toc');
    return;
  }

  const linkMap = new Map();

  headings.forEach((heading, idx) => {
    if (!heading.id) {
      heading.id = `ak-sec-${idx + 1}`;
    }
    const level = heading.tagName.replace('H', '');

    [desktopList, mobileList].forEach((listEl) => {
      if (!listEl) return;
      const li = document.createElement('li');
      const a = document.createElement('a');
      a.className = 'ak-toc-link';
      a.href = `#${heading.id}`;
      a.setAttribute('data-level', level);

      const numSpan = document.createElement('span');
      numSpan.className = 'ak-toc-num';
      numSpan.textContent = String(idx + 1).padStart(2, '0');

      const labelSpan = document.createElement('span');
      labelSpan.textContent = heading.textContent.trim();

      a.appendChild(numSpan);
      a.appendChild(labelSpan);
      li.appendChild(a);
      listEl.appendChild(li);

      if (!linkMap.has(heading.id)) {
        linkMap.set(heading.id, []);
      }
      linkMap.get(heading.id).push(a);
    });
  });

  if (mobileBox) {
    mobileBox.classList.add('has-items');
  }

  let currentActiveId = headings[0].id;
  const setActive = (id) => {
    if (!id) return;
    currentActiveId = id;
    linkMap.forEach((anchors, key) => {
      anchors.forEach((a) => {
        a.classList.toggle('is-active', key === currentActiveId);
      });
    });
  };
  setActive(currentActiveId);

  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver(
      (entries) => {
        const visible = entries
          .filter((entry) => entry.isIntersecting)
          .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
        if (visible.length > 0) {
          setActive(visible[0].target.id);
        }
      },
      { rootMargin: '-70px 0px -65% 0px', threshold: 0.1 }
    );
    headings.forEach((h) => observer.observe(h));
  }
})();
