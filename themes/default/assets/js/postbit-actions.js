(() => {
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

  const showToastNotification = (type, title, message = '') => {
    if (typeof Swal !== 'undefined') {
      Swal.fire({
        icon: type,
        title: title,
        text: message,
        toast: true,
        position: 'top-end',
        timer: 3500,
        showConfirmButton: false,
      });
      return;
    }

    const toast = document.createElement('div');
    toast.className = `fixed bottom-4 right-4 z-50 px-4 py-3 rounded-lg text-sm text-white shadow-lg ${type === 'success' ? 'bg-emerald-600' : type === 'warning' ? 'bg-amber-600' : 'bg-rose-600'}`;
    toast.textContent = title + (message ? `: ${message}` : '');
    document.body.appendChild(toast);
    setTimeout(() => {
      if (toast.parentNode) {
        toast.parentNode.removeChild(toast);
      }
    }, 3500);
  };

  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('.reaction-btn');
    if (!btn || btn.dataset.loading === 'true') return;
    e.preventDefault();

    const endpoint = btn.dataset.endpoint;
    const postId = btn.dataset.postId;
    const csrf = btn.dataset.csrf || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    if (!endpoint || !postId) return;

    btn.dataset.loading = 'true';
    btn.setAttribute('aria-busy', 'true');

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
          syncPostReactions(postId, summary.reactions);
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
          } catch (jsonErr) {}
        }

        showToastNotification((res.status === 401 || res.status === 403) ? 'warning' : 'error', msg);
      }
    } catch (err) {
      if (err.name === 'AbortError') {
        return;
      }

      btn.dataset.active = wasActive ? 'true' : 'false';
      btn.classList.toggle('reaction-btn--active', wasActive);
      if (countSpan) {
        countSpan.textContent = prevCount > 0 ? String(prevCount) : '';
      }

      const lang = document.querySelector('[data-swal-config]')?.dataset || {};
      showToastNotification('error', lang.swalError || '');
    } finally {
      btn.dataset.loading = 'false';
      btn.removeAttribute('aria-busy');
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
      const current = replyArea.value;
      replyArea.value = current ? `${current.trimEnd()}\n\n${quoteText}` : quoteText;
      const editorCard = document.querySelector('#reply-editor') || replyArea;
      const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      editorCard.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth' });
      replyArea.focus({ preventScroll: true });
      replyArea.dispatchEvent(new Event('input', { bubbles: true }));
    } else if (quoteBtn.dataset.loginUrl) {
      window.location.href = quoteBtn.dataset.loginUrl;
    }
  });

  document.addEventListener('click', async (e) => {
    const shareToggleBtn = e.target.closest('[data-action="toggle-share-menu"]');
    if (shareToggleBtn) {
      e.preventDefault();
      e.stopPropagation();
      const wrap = shareToggleBtn.closest('.thread-share-wrap') || shareToggleBtn.parentElement;
      const dropdown = wrap?.querySelector('.thread-share-dropdown');
      if (dropdown) {
        const isHidden = dropdown.hasAttribute('hidden');
        document.querySelectorAll('.thread-share-dropdown').forEach((d) => {
          if (d !== dropdown) {
            d.setAttribute('hidden', '');
            const parentBtn = d.closest('.thread-share-wrap')?.querySelector('[data-action="toggle-share-menu"]');
            if (parentBtn) parentBtn.setAttribute('aria-expanded', 'false');
          }
        });
        if (isHidden) {
          dropdown.removeAttribute('hidden');
          shareToggleBtn.setAttribute('aria-expanded', 'true');
        } else {
          dropdown.setAttribute('hidden', '');
          shareToggleBtn.setAttribute('aria-expanded', 'false');
        }
      }
      return;
    }

    const permalinkBtn = e.target.closest('[data-action="copy-permalink"], .postbit__permalink');
    if (permalinkBtn) {
      e.preventDefault();
      const href = permalinkBtn.getAttribute('href') || '';
      const postId = permalinkBtn.dataset.postId || '';
      const targetHash = href.startsWith('#') && href.length > 1 ? href : (postId !== '' ? `#post-${postId}` : '');
      let fullUrl = window.location.href;
      try {
        if (targetHash) {
          fullUrl = new URL(targetHash, window.location.href).href;
        }
      } catch (_) {
        fullUrl = window.location.href.split('#')[0] + (targetHash || '');
      }
      const copiedMsg = permalinkBtn.dataset.copiedMsg || (document.documentElement.lang === 'en' ? 'Link copied to clipboard!' : (document.documentElement.lang === 'de' ? 'Link in die Zwischenablage kopiert!' : 'Bağlantı panoya kopyalandı!'));
      try {
        if (navigator.clipboard && navigator.clipboard.writeText) {
          await navigator.clipboard.writeText(fullUrl);
        } else {
          const dummy = document.createElement('input');
          document.body.appendChild(dummy);
          dummy.value = fullUrl;
          dummy.select();
          document.execCommand('copy');
          document.body.removeChild(dummy);
        }
        showToastNotification('success', copiedMsg);
      } catch (_) {}
      if (targetHash && targetHash !== '#') {
        try {
          history.pushState(null, '', targetHash);
        } catch (_) {
          window.location.hash = targetHash;
        }
        const targetEl = document.querySelector(targetHash);
        if (targetEl) {
          if (typeof targetEl.scrollIntoView === 'function') {
            targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
          }
          targetEl.classList.remove('postbit--highlighted');
          void targetEl.offsetWidth;
          targetEl.classList.add('postbit--highlighted');
        }
      }
      return;
    }

    const copyShareBtn = e.target.closest('[data-action="copy-share-url"]');
    if (copyShareBtn) {
      e.preventDefault();
      const url = copyShareBtn.dataset.url || window.location.href;
      const copiedMsg = copyShareBtn.dataset.copiedMsg || (document.documentElement.lang === 'en' ? 'Link copied!' : (document.documentElement.lang === 'de' ? 'Link kopiert!' : 'Bağlantı kopyalandı!'));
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
        showToastNotification('success', copiedMsg);
      } catch (_) {}
      const dropdown = copyShareBtn.closest('.thread-share-dropdown');
      if (dropdown) {
        dropdown.setAttribute('hidden', '');
        const parentBtn = dropdown.closest('.thread-share-wrap')?.querySelector('[data-action="toggle-share-menu"]');
        if (parentBtn) parentBtn.setAttribute('aria-expanded', 'false');
      }
      return;
    }

    const shareBtn = e.target.closest('[data-action="share"]');
    if (!shareBtn) return;
    e.preventDefault();

    const swalConfig = document.querySelector('[data-swal-config]')?.dataset || {};
    const url = shareBtn.dataset.url || window.location.href;
    const title = document.title || '';
    const copiedMsg = shareBtn.dataset.copiedMsg || swalConfig.swalCopiedMsg || '';
    const shareTitle = swalConfig.swalShareTitle || '';
    const shareText = swalConfig.swalShareText || '';
    const closeBtnText = swalConfig.swalClose || '';

    if (navigator.share) {
      try {
        await navigator.share({
          title: title,
          url: url,
        });
        return;
      } catch (shareErr) {
        if (shareErr.name === 'AbortError') return;
      }
    }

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
      showToastNotification('success', copiedMsg);
    } catch (err) {
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          title: shareTitle,
          text: shareText,
          input: 'text',
          inputValue: url,
          confirmButtonText: closeBtnText,
          inputAttributes: {
            readonly: 'readonly',
            autofocus: 'autofocus',
          },
        });
      } else {
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4';
        const inner = document.createElement('div');
        inner.className = 'bg-white dark:bg-slate-800 p-4 rounded-xl max-w-md w-full shadow-xl';
        const label = document.createElement('p');
        label.className = 'text-sm font-semibold mb-2';
        label.textContent = shareText;
        const input = document.createElement('input');
        input.type = 'text';
        input.className = 'w-full p-2 border rounded text-sm mb-3';
        input.value = url;
        input.readOnly = true;
        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'btn btn--primary btn--sm';
        closeBtn.textContent = closeBtnText;
        closeBtn.addEventListener('click', () => modal.remove());
        inner.appendChild(label);
        inner.appendChild(input);
        inner.appendChild(closeBtn);
        modal.appendChild(inner);
        document.body.appendChild(modal);
        input.select();
      }
    }
  });

  document.addEventListener('click', (e) => {
    const toggleBtn = e.target.closest('[data-action="toggle-signature"]');
    if (!toggleBtn) return;
    e.preventDefault();

    const targetSelector = toggleBtn.dataset.target;
    if (!targetSelector) return;
    const sigElement = document.querySelector(targetSelector);
    if (!sigElement) return;

    const swalConfig = document.querySelector('[data-swal-config]')?.dataset || {};
    const isExpanded = sigElement.classList.toggle('is-expanded');
    const expandLabel = toggleBtn.dataset.expandLabel || swalConfig.labelExpandSig || '';
    const collapseLabel = toggleBtn.dataset.collapseLabel || swalConfig.labelCollapseSig || '';

    toggleBtn.textContent = isExpanded ? collapseLabel : expandLabel;
    toggleBtn.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
  });

  document.addEventListener('click', (e) => {
    if (!e.target.closest('.thread-share-wrap')) {
      document.querySelectorAll('.thread-share-dropdown:not([hidden])').forEach((d) => {
        d.setAttribute('hidden', '');
        const parentBtn = d.closest('.thread-share-wrap')?.querySelector('[data-action="toggle-share-menu"]');
        if (parentBtn) parentBtn.setAttribute('aria-expanded', 'false');
      });
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      document.querySelectorAll('.thread-share-dropdown:not([hidden])').forEach((d) => {
        d.setAttribute('hidden', '');
        const parentBtn = d.closest('.thread-share-wrap')?.querySelector('[data-action="toggle-share-menu"]');
        if (parentBtn) parentBtn.setAttribute('aria-expanded', 'false');
      });
    }
  });

})();
