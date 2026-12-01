(() => {
  'use strict';

  const cfg = window.AK_CONFIG || {};
  const loadBtn = document.getElementById('ak-load-more');
  const feedContainer = document.getElementById('ak-feed-container');

  if (!loadBtn || !feedContainer || !cfg.ajaxUrl) return;

  loadBtn.addEventListener('click', () => {
    if (loadBtn.getAttribute('data-state') === 'locked') return;

    const nextPage = parseInt(loadBtn.getAttribute('data-next-page') || '2', 10);
    const originalText = loadBtn.textContent;

    loadBtn.setAttribute('data-state', 'locked');
    loadBtn.disabled = true;
    loadBtn.textContent = '正在同步档案...';

    const params = new URLSearchParams({
      action: 'ak_load_more',
      paged: String(nextPage),
    });

    ['cat', 'tag', 'author', 's', 'year', 'monthnum'].forEach((key) => {
      const val = loadBtn.getAttribute(`data-${key}`);
      if (val) params.set(key, val);
    });

    fetch(cfg.ajaxUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: params.toString(),
    })
      .then((res) => res.json())
      .then((res) => {
        if (!res || !res.success || !res.data) {
          throw new Error('Load failed');
        }
        if (res.data.html) {
          feedContainer.insertAdjacentHTML('beforeend', res.data.html);
        }
        if (res.data.has_more) {
          loadBtn.setAttribute('data-next-page', String(res.data.next_page));
          loadBtn.setAttribute('data-state', 'normal');
          loadBtn.disabled = false;
          loadBtn.textContent = originalText;
        } else {
          const endChip = document.createElement('span');
          endChip.className = 'ak-chip ak-chip--telemetry';
          endChip.textContent = 'ALL ARCHIVES LOADED // 已显示全部文章';
          loadBtn.replaceWith(endChip);
        }
      })
      .catch(() => {
        loadBtn.setAttribute('data-state', 'normal');
        loadBtn.disabled = false;
        loadBtn.textContent = originalText;
        if (window.AKToast) {
          window.AKToast('档案加载失败，请重试。', 'error');
        }
      });
  });
})();
