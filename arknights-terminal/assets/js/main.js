(() => {
  'use strict';

  const cfg = window.AK_CONFIG || {};

  // Toast Manager
  const toastRegion = document.getElementById('ak-toast-region');
  let lastCopyToastAt = 0;

  function showToast(message, type = 'info', duration = 3200) {
    if (!toastRegion || !message) return;
    const item = document.createElement('div');
    item.className = `ak-toast${type === 'error' ? ' ak-toast--error' : type === 'warn' ? ' ak-toast--warn' : ''}`;
    item.setAttribute('role', 'status');
    item.textContent = message;
    toastRegion.appendChild(item);
    window.setTimeout(() => {
      item.remove();
    }, duration);
  }
  window.AKToast = showToast;

  // Reading Progress Bar & TOC Rail Meter
  const progressFill = document.getElementById('ak-reading-fill');
  const tocFill = document.getElementById('ak-toc-progress-fill');
  const tocPct = document.getElementById('ak-toc-pct');
  if ((progressFill || tocFill) && cfg.isSingular) {
    let ticking = false;
    const updateProgress = () => {
      ticking = false;
      const doc = document.documentElement;
      const scrollMax = doc.scrollHeight - window.innerHeight;
      const pct = scrollMax <= 0 ? 100 : Math.min(100, Math.max(0, (window.scrollY / scrollMax) * 100));
      const pctFixed = `${pct.toFixed(1)}%`;
      const pctInt = `${Math.round(pct)}%`;
      if (progressFill) progressFill.style.width = pctFixed;
      if (tocFill) tocFill.style.width = pctFixed;
      if (tocPct) tocPct.textContent = pctInt;
    };
    window.addEventListener('scroll', () => {
      if (!ticking) {
        ticking = true;
        window.requestAnimationFrame(updateProgress);
      }
    }, { passive: true });
    updateProgress();
  }

  // Back-to-top Button
  const backTopBtn = document.getElementById('ak-back-top');
  if (backTopBtn) {
    window.addEventListener('scroll', () => {
      backTopBtn.classList.toggle('is-visible', window.scrollY > 360);
    }, { passive: true });
    backTopBtn.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  // Generic Modals (Search, WeChat QR, Reward QR)
  function openModal(modalId) {
    const el = document.getElementById(modalId);
    if (!el) return;
    el.hidden = false;
    document.body.style.overflow = 'hidden';
    const focusTarget = el.querySelector('input[type="search"], input[type="text"], button[data-ak-modal-close]');
    if (focusTarget) {
      window.setTimeout(() => focusTarget.focus(), 20);
    }
  }

  function closeModal(el) {
    if (!el) return;
    el.hidden = true;
    const anyOpen = Array.from(document.querySelectorAll('.ak-modal, .ak-mobile-drawer, .ak-lightbox')).some((m) => !m.hidden);
    if (!anyOpen) {
      document.body.style.overflow = '';
    }
  }

  document.addEventListener('click', (e) => {
    const openBtn = e.target.closest('[data-ak-modal-open]');
    if (openBtn) {
      e.preventDefault();
      openModal(openBtn.getAttribute('data-ak-modal-open'));
      return;
    }

    const closeBtn = e.target.closest('[data-ak-modal-close]');
    if (closeBtn) {
      e.preventDefault();
      closeModal(closeBtn.closest('.ak-modal, .ak-mobile-drawer'));
      return;
    }

    if (e.target.classList && (e.target.classList.contains('ak-modal') || e.target.classList.contains('ak-mobile-drawer'))) {
      closeModal(e.target);
    }
  });

  // Mobile Navigation Drawer
  const mobileMenuBtn = document.getElementById('ak-mobile-menu-btn');
  const mobileDrawer = document.getElementById('ak-mobile-drawer');
  if (mobileMenuBtn && mobileDrawer) {
    mobileMenuBtn.addEventListener('click', () => {
      openModal('ak-mobile-drawer');
    });
  }

  // Keyboard Shortcut '/' -> Search Modal, 'Escape' -> Close open modals
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      document.querySelectorAll('.ak-modal, .ak-mobile-drawer').forEach((m) => {
        if (!m.hidden) closeModal(m);
      });
      return;
    }

    if (e.key === '/' && !e.ctrlKey && !e.metaKey && !e.altKey) {
      const tag = document.activeElement ? document.activeElement.tagName : '';
      const editable = document.activeElement && document.activeElement.isContentEditable;
      if (!['INPUT', 'TEXTAREA', 'SELECT'].includes(tag) && !editable) {
        e.preventDefault();
        openModal('ak-search-modal');
      }
    }
  });

  // Cache-safe View Counter (POST admin-ajax.php once per browser session per post)
  if (cfg.trackViews && cfg.postId > 0 && cfg.ajaxUrl) {
    const storageKey = `ak_viewed_${cfg.postId}`;
    let alreadyTracked = false;
    try {
      alreadyTracked = Boolean(window.sessionStorage.getItem(storageKey));
    } catch (_) {
      alreadyTracked = false;
    }

    if (!alreadyTracked) {
      const body = new URLSearchParams({
        action: 'ak_track_view',
        post_id: String(cfg.postId),
      });
      fetch(cfg.ajaxUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: body.toString(),
      })
        .then((res) => res.json())
        .then((res) => {
          if (res && res.success && res.data && res.data.formatted) {
            document.querySelectorAll('[data-ak-view-count]').forEach((node) => {
              node.textContent = res.data.formatted;
            });
            try {
              window.sessionStorage.setItem(storageKey, '1');
            } catch (_) {}
          }
        })
        .catch(() => {});
    }
  }

  // Post Like Button (specs_zan compatible)
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-ak-like-btn]');
    if (!btn || !cfg.ajaxUrl) return;
    e.preventDefault();
    if (btn.dataset.loading === '1') return;

    const postId = btn.getAttribute('data-post-id');
    if (!postId) return;

    btn.dataset.loading = '1';
    const body = new URLSearchParams({
      action: 'ak_like_post',
      nonce: cfg.nonce || '',
      post_id: postId,
    });

    fetch(cfg.ajaxUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString(),
    })
      .then((res) => res.json())
      .then((res) => {
        btn.dataset.loading = '0';
        if (res && res.success && res.data) {
          btn.classList.add('is-liked');
          btn.setAttribute('data-state', 'on');
          const countEl = btn.querySelector('.ak-like-count');
          if (countEl) countEl.textContent = String(res.data.count);
          showToast('已记录赞赏标记。');
        }
      })
      .catch(() => {
        btn.dataset.loading = '0';
        showToast('网络通信异常，请稍后重试。', 'error');
      });
  });

  // Copy Helper (Clipboard API with HTTP-origin textarea fallback)
  function copyTextSafe(text) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text);
    }
    return new Promise((resolve, reject) => {
      const ta = document.createElement('textarea');
      ta.value = text;
      ta.style.position = 'fixed';
      ta.style.left = '-9999px';
      document.body.appendChild(ta);
      ta.select();
      try {
        document.execCommand('copy');
        resolve();
      } catch (err) {
        reject(err);
      } finally {
        ta.remove();
      }
    });
  }

  // Inject Copy Button on Native <pre> Code Blocks
  document.querySelectorAll('.ak-entry-content pre:not(.EnlighterJSRAW):not(.wp-block-verse)').forEach((pre) => {
    if (pre.parentElement && pre.parentElement.classList.contains('ak-code-wrap')) return;
    const wrap = document.createElement('div');
    wrap.className = 'ak-code-wrap';
    pre.parentNode.insertBefore(wrap, pre);
    wrap.appendChild(pre);

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'ak-code-copy-btn';
    btn.textContent = 'COPY';
    btn.setAttribute('aria-label', '复制代码');
    btn.addEventListener('click', () => {
      const code = pre.querySelector('code');
      const text = code ? code.innerText : pre.innerText;
      copyTextSafe(text)
        .then(() => {
          btn.textContent = 'COPIED';
          showToast('代码片段已写入剪贴板。');
          window.setTimeout(() => {
            btn.textContent = 'COPY';
          }, 1800);
        })
        .catch(() => {
          showToast('无法访问剪贴板，请手动复制。', 'warn');
        });
    });
    wrap.appendChild(btn);
  });

  // Optional Copy Copyright Toast
  if (cfg.copyNoticeEnabled && cfg.copyNoticeText) {
    document.addEventListener('copy', () => {
      const now = Date.now();
      if (now - lastCopyToastAt > 4000) {
        lastCopyToastAt = now;
        showToast(cfg.copyNoticeText, 'info', 2600);
      }
    });
  }

  // Live Lobby Tactical Clock
  const liveClock = document.getElementById('ak-live-clock');
  if (liveClock) {
    const pad2 = (n) => String(n).padStart(2, '0');
    const tickClock = () => {
      const d = new Date();
      liveClock.textContent = `${d.getFullYear()}/${pad2(d.getMonth() + 1)}/${pad2(d.getDate())} ${pad2(d.getHours())}:${pad2(d.getMinutes())}:${pad2(d.getSeconds())}`;
    };
    tickClock();
    window.setInterval(tickClock, 1000);
  }

  // Feed Grid / Log View Switcher (persisted per browser session)
  const feedContainer = document.getElementById('ak-feed-container');
  const viewButtons = Array.from(document.querySelectorAll('[data-ak-view-toggle]'));
  if (feedContainer && feedContainer.classList.contains('ak-feed-grid') && viewButtons.length > 0) {
    const applyViewMode = (mode) => {
      const isLog = mode === 'log';
      feedContainer.classList.toggle('is-log-view', isLog);
      viewButtons.forEach((btn) => {
        const active = btn.getAttribute('data-ak-view-toggle') === (isLog ? 'log' : 'grid');
        btn.setAttribute('data-state', active ? 'selected' : 'normal');
      });
    };

    try {
      const saved = window.localStorage.getItem('ak_feed_view');
      if (saved === 'log' || saved === 'grid') {
        applyViewMode(saved);
      }
    } catch (_) {}

    viewButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const nextMode = btn.getAttribute('data-ak-view-toggle') === 'log' ? 'log' : 'grid';
        applyViewMode(nextMode);
        try {
          window.localStorage.setItem('ak_feed_view', nextMode);
        } catch (_) {}
      });
    });
  }

  // Post Share Link Copy Button
  document.addEventListener('click', (e) => {
    const shareBtn = e.target.closest('[data-ak-copy-link]');
    if (!shareBtn) return;
    e.preventDefault();
    const url = shareBtn.getAttribute('data-copy-url') || window.location.href;
    const labelSpan = shareBtn.querySelector('span');
    copyTextSafe(url)
      .then(() => {
        if (labelSpan) {
          labelSpan.textContent = '已复制';
          window.setTimeout(() => {
            labelSpan.textContent = '复制链接';
          }, 1800);
        }
        showToast('档案链接已写入剪贴板。');
      })
      .catch(() => {
        showToast('无法访问剪贴板，请手动复制地址栏链接。', 'warn');
      });
  });
})();
