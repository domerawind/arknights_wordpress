(() => {
  'use strict';

  const cfg = window.AK_CONFIG || {};
  const form = document.getElementById('commentform');
  const countBadge = document.getElementById('ak-comment-count-badge');

  if (form && cfg.ajaxComments && cfg.ajaxUrl) {
    form.addEventListener('submit', (e) => {
      e.preventDefault();

      if (cfg.requireNoRobot) {
        const robotBox = form.querySelector('input[name="no-robot"]');
        if (robotBox && !robotBox.checked) {
          if (window.AKToast) window.AKToast('请先勾选「打卡」以确认非自动发送。', 'warn');
          robotBox.focus();
          return;
        }
      }

      const submitBtn = form.querySelector('#submit');
      const originalVal = submitBtn ? submitBtn.value : '';
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.setAttribute('data-state', 'locked');
        submitBtn.value = '正在发送通讯...';
      }

      const fd = new FormData(form);
      fd.set('action', 'ak_submit_comment');

      fetch(cfg.ajaxUrl, {
        method: 'POST',
        body: fd,
      })
        .then((res) => res.json())
        .then((res) => {
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.setAttribute('data-state', 'normal');
            submitBtn.value = originalVal;
          }
          if (!res || !res.success || !res.data) {
            const errMsg = (res && res.data && res.data.message) ? res.data.message : '发送失败，请检查输入信息。';
            if (window.AKToast) window.AKToast(errMsg, 'error');
            return;
          }

          const emptyMsg = document.getElementById('ak-no-comments');
          if (emptyMsg) emptyMsg.remove();

          let targetList = document.getElementById('ak-comment-list');
          if (!targetList) {
            targetList = document.createElement('ul');
            targetList.id = 'ak-comment-list';
            targetList.className = 'ak-comment-list';
            const commentsMain = document.getElementById('ak-comments-main');
            const respondWrap = commentsMain ? commentsMain.querySelector('.ak-comment-respond') : null;
            if (commentsMain && respondWrap) {
              commentsMain.insertBefore(targetList, respondWrap);
            } else if (commentsMain) {
              commentsMain.appendChild(targetList);
            }
          }

          const parentId = parseInt(res.data.parent_id || '0', 10);
          if (parentId > 0) {
            const parentLi = document.getElementById(`comment-${parentId}`);
            if (parentLi) {
              let childUl = parentLi.querySelector(':scope > ul.children');
              if (!childUl) {
                childUl = document.createElement('ul');
                childUl.className = 'children';
                parentLi.appendChild(childUl);
              }
              childUl.insertAdjacentHTML('beforeend', res.data.html);
            } else {
              targetList.insertAdjacentHTML('beforeend', res.data.html);
            }
          } else {
            targetList.insertAdjacentHTML('beforeend', res.data.html);
          }

          if (countBadge && res.data.count_text) {
            countBadge.textContent = res.data.count_text;
          }

          const textarea = form.querySelector('#comment');
          if (textarea) textarea.value = '';

          const cancelLink = document.getElementById('cancel-comment-reply-link');
          if (cancelLink && cancelLink.style.display !== 'none') {
            cancelLink.click();
          }

          const inserted = document.getElementById(`comment-${res.data.comment_id}`);
          if (inserted) {
            inserted.scrollIntoView({ behavior: 'smooth', block: 'center' });
          }

          if (window.AKToast) window.AKToast('通讯已发送至归档列表。');
        })
        .catch(() => {
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.setAttribute('data-state', 'normal');
            submitBtn.value = originalVal;
          }
          if (window.AKToast) window.AKToast('网络异常，发送未完成。', 'error');
        });
    });
  }

  // Admin quick delete
  document.addEventListener('click', (e) => {
    const delBtn = e.target.closest('.ak-comment-delete');
    if (!delBtn || !cfg.ajaxUrl) return;
    e.preventDefault();
    if (!window.confirm('确认将该条评论移入回收站？')) return;

    const commentId = delBtn.getAttribute('data-comment-id');
    const nonce = delBtn.getAttribute('data-nonce');
    const body = new URLSearchParams({
      action: 'ak_delete_comment',
      comment_id: commentId || '',
      nonce: nonce || '',
    });

    fetch(cfg.ajaxUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString(),
    })
      .then((res) => res.json())
      .then((res) => {
        if (res && res.success) {
          const li = document.getElementById(`comment-${commentId}`);
          if (li) li.remove();
          if (window.AKToast) window.AKToast('评论已删除。');
        } else {
          if (window.AKToast) window.AKToast('删除失败或权限不足。', 'error');
        }
      })
      .catch(() => {
        if (window.AKToast) window.AKToast('删除请求失败。', 'error');
      });
  });
})();
