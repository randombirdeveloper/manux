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
          let msg = lang.swalError || 'Bir hata oluştu.';

          if (res.status === 401) {
            msg = lang.swalUnauthorized || lang.swalInfo || 'Oturum açmanız gerekiyor.';
          } else if (res.status === 403) {
            msg = lang.swalForbidden || lang.swalInfo || 'Bu işlem için yetkiniz yok.';
          } else if (res.status === 429) {
            const retryAfter = res.headers.get('Retry-After');
            msg = retryAfter
              ? `Çok fazla istek gönderildi. Lütfen ${retryAfter} saniye sonra tekrar deneyin.`
              : 'Çok fazla istek gönderildi. Lütfen biraz bekleyin.';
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
          title: lang.swalError || 'İstek gerçekleştirilemedi.',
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
    const replyArea = document.querySelector('textarea[name="content"]');
    if (replyArea) {
      const quoteText = `[quote="${author}"]\n${text}\n[/quote]\n\n`;
      replyArea.value += quoteText;
      replyArea.focus();
      replyArea.scrollIntoView({ behavior: 'smooth' });
    }
  });
});
