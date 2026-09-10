document.addEventListener('DOMContentLoaded', () => {
  const activeControllers = new Map();

  const syncPostReactions = (postId, reactionsList) => {
    const postContainer = document.querySelector(`#post-${postId}`) || document.querySelector(`[data-post-id="${postId}"]`);
    if (!postContainer || !Array.isArray(reactionsList)) return;

    const reactionMap = new Map();
    reactionsList.forEach((r) => {
      reactionMap.set(r.type, {
        count: parseInt(r.count || 0, 10),
        active: Boolean(r.reacted_by_me),
      });
    });

    const buttons = postContainer.querySelectorAll('.reaction-btn');
    buttons.forEach((btn) => {
      const type = btn.dataset.reactionType;
      const state = reactionMap.get(type) || { count: 0, active: false };
      btn.dataset.active = state.active ? 'true' : 'false';
      btn.classList.toggle('reaction-btn--active', state.active);
      const countSpan = btn.querySelector('.count');
      if (countSpan) {
        countSpan.textContent = state.count > 0 ? String(state.count) : '';
      }
    });
  };

  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('.reaction-btn');
    if (!btn) return;
    e.preventDefault();

    const endpoint = btn.dataset.endpoint;
    const postId = btn.dataset.postId;
    const csrf = btn.dataset.csrf || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    if (!endpoint || !postId) return;

    const requestKey = `${postId}-${btn.dataset.reactionType}`;
    if (activeControllers.has(requestKey)) {
      activeControllers.get(requestKey).abort();
    }
    const controller = new AbortController();
    activeControllers.set(requestKey, controller);

    const wasActive = btn.dataset.active === 'true';
    const countSpan = btn.querySelector('.count');
    const prevCount = parseInt(countSpan?.textContent || '0', 10);
    const newCount = wasActive ? Math.max(0, prevCount - 1) : prevCount + 1;

    btn.dataset.active = wasActive ? 'false' : 'true';
    btn.classList.toggle('reaction-btn--active', !wasActive);
    if (countSpan) {
      countSpan.textContent = newCount > 0 ? String(newCount) : '';
    }

    const method = wasActive ? 'DELETE' : 'PUT';

    try {
      const res = await fetch(endpoint, {
        method: method,
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrf,
          'Accept': 'application/json',
        },
        signal: controller.signal,
      });

      if (res.ok) {
        let summary = null;
        if (res.status === 200) {
          const data = await res.json();
          summary = data?.data?.summary || data?.summary;
        }

        if (!summary) {
          const summaryRes = await fetch(`/api/v1/posts/${postId}/reactions`, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
          });
          if (summaryRes.ok) {
            const summaryData = await summaryRes.json();
            summary = summaryData?.data?.summary || summaryData?.summary;
          }
        }

        if (summary && Array.isArray(summary.reactions)) {
          syncPostReactions(postId, summary.reactions);
        }
      } else {
        btn.dataset.active = wasActive ? 'true' : 'false';
        btn.classList.toggle('reaction-btn--active', wasActive);
        if (countSpan) {
          countSpan.textContent = prevCount > 0 ? String(prevCount) : '';
        }

        if (typeof Swal !== 'undefined') {
          const lang = document.querySelector('[data-swal-config]')?.dataset || {};
          let msg = lang.swalError || '';

          if (res.status === 401) {
            msg = lang.swalUnauthorized || lang.swalInfo || '';
          } else if (res.status === 403) {
            msg = lang.swalForbidden || lang.swalInfo || '';
          } else if (res.status === 429) {
            msg = lang.swalRateLimit || lang.swalError || '';
          } else if (res.status === 422) {
            try {
              const errData = await res.json();
              msg = errData?.error?.message || errData?.message || msg;
            } catch (jsonErr) {
              console.error('Failed to parse 422 error response:', jsonErr);
            }
          }

          Swal.fire({
            icon: (res.status === 401 || res.status === 403) ? 'warning' : 'error',
            title: msg,
            text: '',
            toast: true,
            position: 'top-end',
            timer: 3500,
            showConfirmButton: false,
          });
        }
      }
    } catch (err) {
      if (err.name === 'AbortError') {
        return;
      }
      console.error('Reaction request error:', err);

      btn.dataset.active = wasActive ? 'true' : 'false';
      btn.classList.toggle('reaction-btn--active', wasActive);
      if (countSpan) {
        countSpan.textContent = prevCount > 0 ? String(prevCount) : '';
      }

      if (typeof Swal !== 'undefined') {
        const lang = document.querySelector('[data-swal-config]')?.dataset || {};
        Swal.fire({
          icon: 'error',
          title: lang.swalError || '',
          text: '',
          toast: true,
          position: 'top-end',
          timer: 3000,
          showConfirmButton: false,
        });
      }
    } finally {
      if (activeControllers.get(requestKey) === controller) {
        activeControllers.delete(requestKey);
      }
    }
  });

  document.addEventListener('click', (e) => {
    const quoteBtn = e.target.closest('[data-action="quote"]');
    if (!quoteBtn) return;
    e.preventDefault();

    const author = quoteBtn.dataset.author || '';
    const text = quoteBtn.dataset.content || '';
    const replyArea = document.querySelector('#thread-reply-textarea') || document.querySelector('textarea[name="content"]');
    if (replyArea) {
      const quoteText = `> **${author}:**\n> ${text.split('\n').join('\n> ')}\n\n`;
      replyArea.value += quoteText;
      replyArea.focus();
      const editorCard = document.querySelector('#reply-editor');
      if (editorCard) {
        editorCard.scrollIntoView({ behavior: 'smooth' });
      } else {
        replyArea.scrollIntoView({ behavior: 'smooth' });
      }
    }
  });

  document.addEventListener('click', (e) => {
    const formatBtn = e.target.closest('[data-format]');
    if (!formatBtn) return;
    e.preventDefault();

    const format = formatBtn.dataset.format;
    const textarea = document.querySelector('#thread-reply-textarea') || document.querySelector('textarea[name="content"]');
    if (!textarea) return;

    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const selected = textarea.value.substring(start, end);
    let replacement = '';
    let cursorOffset = 0;

    switch (format) {
      case 'bold':
        replacement = `**${selected || 'bold text'}**`;
        cursorOffset = selected ? replacement.length : 2;
        break;
      case 'italic':
        replacement = `*${selected || 'italic text'}*`;
        cursorOffset = selected ? replacement.length : 1;
        break;
      case 'code':
        replacement = selected.includes('\n') ? `\`\`\`\n${selected}\n\`\`\`` : `\`${selected || 'code'}\``;
        cursorOffset = selected ? replacement.length : 1;
        break;
      case 'link':
        replacement = `[${selected || 'link text'}](url)`;
        cursorOffset = selected ? replacement.length : 1;
        break;
      case 'quote':
        replacement = `> ${selected || 'quote text'}\n`;
        cursorOffset = selected ? replacement.length : 2;
        break;
    }

    textarea.setRangeText(replacement, start, end, 'end');
    textarea.focus();
  });

  document.addEventListener('click', async (e) => {
    const shareBtn = e.target.closest('[data-action="share"]');
    if (!shareBtn) return;
    e.preventDefault();

    const url = shareBtn.dataset.url || window.location.href;
    try {
      if (navigator.clipboard && navigator.clipboard.writeText) {
        await navigator.clipboard.writeText(url);
      } else {
        const dummy = document.createElement('input');
        document.body.appendChild(dummy);
        dummy.value = url;
        dummy.select();
        document.execCommand('copy');
        document.body.removeChild(dummy);
      }

      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'success',
          title: 'Bağlantı panoya kopyalandı!',
          toast: true,
          position: 'top-end',
          timer: 2500,
          showConfirmButton: false,
        });
      }
    } catch (err) {
      console.error('Copy failed:', err);
    }
  });

  document.addEventListener('click', async (e) => {
    const delBtn = e.target.closest('[data-action="delete-post"]');
    if (!delBtn) return;
    e.preventDefault();

    const postId = delBtn.dataset.postId;
    const confirmMsg = delBtn.dataset.confirm || 'Bu mesajı silmek istediğinize emin misiniz?';
    if (!postId) return;

    if (typeof Swal !== 'undefined') {
      const result = await Swal.fire({
        title: confirmMsg,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sil',
        cancelButtonText: 'İptal',
        confirmButtonColor: '#e11d48',
      });
      if (!result.isConfirmed) return;
    }

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    try {
      const res = await fetch(`/api/v1/posts/${postId}`, {
        method: 'DELETE',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrf,
          'Accept': 'application/json',
        },
      });
      if (res.ok) {
        const postElement = document.querySelector(`#post-${postId}`);
        if (postElement) {
          postElement.remove();
        }
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'success',
            title: 'Mesaj silindi.',
            toast: true,
            position: 'top-end',
            timer: 2000,
            showConfirmButton: false,
          });
        }
      }
    } catch (err) {
      console.error('Delete post error:', err);
    }
  });

  document.addEventListener('click', async (e) => {
    const reportBtn = e.target.closest('[data-report-post]');
    if (!reportBtn) return;
    e.preventDefault();

    const postId = reportBtn.dataset.postId || reportBtn.dataset.reportPost;
    if (!postId) return;

    if (typeof Swal !== 'undefined') {
      const { value: reason } = await Swal.fire({
        title: 'İçeriği Raporla',
        input: 'textarea',
        inputPlaceholder: 'Raporlama gerekçenizi yazın...',
        showCancelButton: true,
        confirmButtonText: 'Gönder',
        cancelButtonText: 'İptal',
        inputValidator: (value) => {
          if (!value || !value.trim()) {
            return 'Lütfen bir gerekçe belirtin.';
          }
        }
      });

      if (reason) {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        try {
          const res = await fetch('/api/v1/reports', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrf,
              'Accept': 'application/json',
            },
            body: JSON.stringify({
              target_type: 'post',
              target_id: parseInt(postId, 10),
              reason: reason.trim(),
            }),
          });
          Swal.fire({
            icon: res.ok ? 'success' : 'error',
            title: res.ok ? 'Raporunuz iletildi.' : 'İşlem başarısız oldu.',
            toast: true,
            position: 'top-end',
            timer: 3000,
            showConfirmButton: false,
          });
        } catch (err) {
          console.error('Report error:', err);
        }
      }
    }
  });

  const setupCodeCopyButtons = () => {
    document.querySelectorAll('.postbit__message pre').forEach((pre) => {
      if (pre.querySelector('.code-copy-btn')) return;

      const copyBtn = document.createElement('button');
      copyBtn.type = 'button';
      copyBtn.className = 'code-copy-btn';
      copyBtn.setAttribute('aria-label', 'Kodu Kopyala');

      const copyIcon = document.createElement('i');
      copyIcon.className = 'fa-regular fa-copy';
      copyBtn.appendChild(copyIcon);

      copyBtn.addEventListener('click', async () => {
        const code = pre.querySelector('code')?.innerText || pre.innerText;
        try {
          await navigator.clipboard.writeText(code);
          const checkIcon = document.createElement('i');
          checkIcon.className = 'fa-solid fa-check text-emerald-400';
          copyBtn.replaceChildren(checkIcon);
          setTimeout(() => {
            const resetIcon = document.createElement('i');
            resetIcon.className = 'fa-regular fa-copy';
            copyBtn.replaceChildren(resetIcon);
          }, 2000);
        } catch (copyErr) {
          console.error(copyErr);
        }
      });

      pre.appendChild(copyBtn);
    });
  };

  setupCodeCopyButtons();
});
