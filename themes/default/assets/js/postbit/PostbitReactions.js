import { PostbitNotificationHelper } from './PostbitNotificationHelper.js';

export class PostbitReactions {
  static activeControllers = new Map();

  static syncPostReactions(postId, reactionsList) {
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
  }

  static init() {
    document.addEventListener('click', async (e) => {
      const btn = e.target.closest('.reaction-btn');
      if (!btn || btn.dataset.loading === 'true') return;
      e.preventDefault();

      if (btn.dataset.guest === 'true') {
        const lang = document.querySelector('[data-swal-config]')?.dataset || {};
        const msg = lang.swalUnauthorized || lang.swalInfo || '';
        if (msg) {
          PostbitNotificationHelper.showToastNotification('warning', msg);
        }
        if (btn.dataset.loginUrl) {
          window.location.href = btn.dataset.loginUrl;
        }
        return;
      }

      const endpoint = btn.dataset.endpoint;
      const postId = btn.dataset.postId;
      const csrf = btn.dataset.csrf || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      if (!endpoint || !postId) return;

      btn.dataset.loading = 'true';
      btn.setAttribute('aria-busy', 'true');

      const requestKey = `${postId}-${btn.dataset.reactionType}`;
      if (PostbitReactions.activeControllers.has(requestKey)) {
        PostbitReactions.activeControllers.get(requestKey).abort();
      }
      const controller = new AbortController();
      PostbitReactions.activeControllers.set(requestKey, controller);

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
            const reactionsUrl = btn.dataset.endpoint ? btn.dataset.endpoint.replace(/\/[^\/]+$/, '') : '';
            if (reactionsUrl) {
              const summaryRes = await fetch(reactionsUrl, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
              });
              if (summaryRes.ok) {
                const summaryData = await summaryRes.json();
                summary = summaryData?.data?.summary || summaryData?.summary;
              }
            }
          }

          if (summary && Array.isArray(summary.reactions)) {
            PostbitReactions.syncPostReactions(postId, summary.reactions);
          }
        } else {
          btn.dataset.active = wasActive ? 'true' : 'false';
          btn.classList.toggle('reaction-btn--active', wasActive);
          if (countSpan) {
            countSpan.textContent = prevCount > 0 ? String(prevCount) : '';
          }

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
            } catch (_) {}
          }

          PostbitNotificationHelper.showToastNotification((res.status === 401 || res.status === 403) ? 'warning' : 'error', msg);
        }
      } catch (err) {
        if (err.name === 'AbortError') return;

        btn.dataset.active = wasActive ? 'true' : 'false';
        btn.classList.toggle('reaction-btn--active', wasActive);
        if (countSpan) {
          countSpan.textContent = prevCount > 0 ? String(prevCount) : '';
        }

        const lang = document.querySelector('[data-swal-config]')?.dataset || {};
        PostbitNotificationHelper.showToastNotification('error', lang.swalError || '');
      } finally {
        btn.dataset.loading = 'false';
        btn.removeAttribute('aria-busy');
        if (PostbitReactions.activeControllers.get(requestKey) === controller) {
          PostbitReactions.activeControllers.delete(requestKey);
        }
      }
    });
  }
}
