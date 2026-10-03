export function initTopicActions() {
  if (window.__topicActionsInitialized) {
    return;
  }
  window.__topicActionsInitialized = true;
  const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  document.addEventListener('click', async (e) => {
    const bookmarkBtn = e.target.closest('[data-remove-bookmark]');
    if (bookmarkBtn) {
      const threadId = bookmarkBtn.dataset.threadId;
      const confirmText = bookmarkBtn.dataset.confirmText || '';
      const successText = bookmarkBtn.dataset.successText || '';
      const swalConfig = document.querySelector('[data-swal-config]');
      const errorText = bookmarkBtn.dataset.errorText || swalConfig?.dataset.swalReportFail || '';
      const yesText = bookmarkBtn.dataset.yesText || swalConfig?.dataset.swalConfirmYes || '';
      const cancelText = bookmarkBtn.dataset.cancelText || swalConfig?.dataset.swalCancel || '';

      if (typeof window.Swal !== 'undefined' && confirmText) {
        const result = await window.Swal.fire({
          title: confirmText,
          icon: 'question',
          showCancelButton: true,
          confirmButtonText: yesText || undefined,
          cancelButtonText: cancelText || undefined
        });
        if (!result.isConfirmed) return;
      }

      const card = bookmarkBtn.closest('[data-bookmark-card]');
      const badge = document.querySelector('[data-bookmark-count]');
      const originalCount = badge ? parseInt(badge.textContent || '0', 10) : 0;

      if (card) {
        card.classList.add('opacity-30', 'pointer-events-none');
        card.style.opacity = '0.3';
      }
      if (badge && originalCount > 0) {
        badge.textContent = String(originalCount - 1);
      }

      try {
        const bTpl = window.__appConfig?.api?.threadBookmarkTemplate || '';
        const url = bTpl ? bTpl.replace(':id', encodeURIComponent(threadId)) : '';
        if (!url) return;
        const res = await fetch(url, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken()
          }
        });

        if (res.ok) {
          if (card) {
            card.remove();
          }
          const remaining = document.querySelectorAll('[data-bookmark-card]').length;
          if (badge) badge.textContent = String(remaining);

          if (remaining === 0) {
            try {
              location.reload();
            } catch (_) {}
          } else if (typeof window.Swal !== 'undefined' && successText) {
            window.Swal.fire({
              icon: 'success',
              title: successText,
              toast: true,
              position: 'top-end',
              showConfirmButton: false,
              timer: 2500
            });
          }
        } else {
          throw new Error();
        }
      } catch (_) {
        if (card) {
          card.classList.remove('opacity-30', 'pointer-events-none');
          card.style.opacity = '1';
        }
        if (badge) {
          badge.textContent = String(originalCount);
        }
        if (typeof window.Swal !== 'undefined' && errorText) {
          window.Swal.fire({
            icon: 'error',
            title: errorText,
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000
          });
        }
      }
      return;
    }

    const subBtn = e.target.closest('[data-unfollow-thread]');
    if (subBtn) {
      const threadId = subBtn.dataset.threadId;
      const confirmText = subBtn.dataset.confirmText || '';
      const successText = subBtn.dataset.successText || '';
      const swalConfig = document.querySelector('[data-swal-config]');
      const errorText = subBtn.dataset.errorText || swalConfig?.dataset.swalReportFail || '';
      const yesText = subBtn.dataset.yesText || swalConfig?.dataset.swalConfirmYes || '';
      const cancelText = subBtn.dataset.cancelText || swalConfig?.dataset.swalCancel || '';

      if (typeof window.Swal !== 'undefined' && confirmText) {
        const result = await window.Swal.fire({
          title: confirmText,
          icon: 'question',
          showCancelButton: true,
          confirmButtonText: yesText || undefined,
          cancelButtonText: cancelText || undefined
        });
        if (!result.isConfirmed) return;
      }

      const card = subBtn.closest('[data-subscription-card]');
      const badge = document.querySelector('[data-subscription-count]');
      const originalCount = badge ? parseInt(badge.textContent || '0', 10) : 0;

      if (card) {
        card.classList.add('opacity-30', 'pointer-events-none');
      }
      if (badge && originalCount > 0) {
        badge.textContent = String(originalCount - 1);
      }

      try {
        const sTpl = window.__appConfig?.api?.threadSubscribeTemplate || '';
        const url = sTpl ? sTpl.replace(':id', encodeURIComponent(threadId)) : '';
        if (!url) return;
        const res = await fetch(url, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken()
          }
        });

        if (res.ok) {
          if (card) {
            card.remove();
          }
          const remaining = document.querySelectorAll('[data-subscription-card]').length;
          if (badge) badge.textContent = String(remaining);

          if (remaining === 0) {
            try {
              location.reload();
            } catch (_) {}
          } else if (typeof window.Swal !== 'undefined' && successText) {
            window.Swal.fire({
              icon: 'success',
              title: successText,
              toast: true,
              position: 'top-end',
              showConfirmButton: false,
              timer: 2500
            });
          }
        } else {
          throw new Error();
        }
      } catch (_) {
        if (card) {
          card.classList.remove('opacity-30', 'pointer-events-none');
        }
        if (badge) {
          badge.textContent = String(originalCount);
        }
        if (typeof window.Swal !== 'undefined' && errorText) {
          window.Swal.fire({
            icon: 'error',
            title: errorText,
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000
          });
        }
      }
      return;
    }

    const toggleBookmarkBtn = e.target.closest('[data-toggle-bookmark]');
    if (toggleBookmarkBtn) {
      const threadId = toggleBookmarkBtn.dataset.threadId;
      const icon = toggleBookmarkBtn.querySelector('i');
      const wasBookmarked = toggleBookmarkBtn.classList.contains('active') || icon?.classList.contains('fa-solid');
      const swalConfig = document.querySelector('[data-swal-config]');
      const errorText = toggleBookmarkBtn.dataset.errorText || swalConfig?.dataset.swalReportFail || '';

      toggleBookmarkBtn.classList.toggle('active', !wasBookmarked);
      if (icon) {
        icon.classList.toggle('fa-solid', !wasBookmarked);
        icon.classList.toggle('fa-regular', wasBookmarked);
        icon.classList.toggle('text-primary', !wasBookmarked);
      }

      try {
        const bTpl = window.__appConfig?.api?.threadBookmarkTemplate || '';
        const url = bTpl ? bTpl.replace(':id', encodeURIComponent(threadId)) : '';
        if (!url) return;
        const res = await fetch(url, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken()
          }
        });

        if (!res.ok) {
          throw new Error();
        }
      } catch (_) {
        toggleBookmarkBtn.classList.toggle('active', wasBookmarked);
        if (icon) {
          icon.classList.toggle('fa-solid', wasBookmarked);
          icon.classList.toggle('fa-regular', !wasBookmarked);
          icon.classList.toggle('text-primary', wasBookmarked);
        }
        if (typeof window.Swal !== 'undefined' && errorText) {
          window.Swal.fire({
            icon: 'error',
            title: errorText,
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000
          });
        }
      }
      return;
    }

    const followBtn = e.target.closest('[data-action="follow-thread"], [data-toggle-subscribe]');
    if (followBtn) {
      e.preventDefault();
      const threadId = followBtn.dataset.threadId;
      if (!threadId) return;

      const icon = followBtn.querySelector('i');
      const textSpan = followBtn.querySelector('span');
      const isSubbed = followBtn.dataset.subscribed === 'true' || followBtn.classList.contains('is-active') || followBtn.classList.contains('active') || icon?.classList.contains('fa-solid');
      const nextSubbed = !isSubbed;

      followBtn.disabled = true;
      followBtn.classList.add('opacity-70');

      try {
        const sTpl = window.__appConfig?.api?.threadSubscribeTemplate || '/api/v1/threads/:id/subscribe';
        const url = sTpl.replace(':id', encodeURIComponent(threadId));
        const res = await fetch(url, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-Token': getCsrfToken()
          }
        });

        if (!res.ok) {
          throw new Error('Subscribe request failed');
        }

        const data = await res.json().catch(() => ({}));
        const serverSubbed = typeof data.subscribed === 'boolean' ? data.subscribed : nextSubbed;

        followBtn.dataset.subscribed = serverSubbed ? 'true' : 'false';
        followBtn.setAttribute('aria-pressed', serverSubbed ? 'true' : 'false');
        followBtn.classList.toggle('is-active', serverSubbed);
        followBtn.classList.toggle('active', serverSubbed);

        if (icon) {
          if (serverSubbed) {
            icon.className = 'fa-solid fa-bookmark text-primary text-xs';
          } else {
            icon.className = 'fa-regular fa-bookmark text-xs';
          }
        }

        if (textSpan) {
          const swalConfig = document.querySelector('[data-swal-config]')?.dataset || {};
          const unfollowLabel = followBtn.dataset.unfollowLabel || followBtn.dataset.followingLabel || swalConfig.unfollowLabel || swalConfig.followingLabel || '';
          const followLabel = followBtn.dataset.followLabel || swalConfig.followLabel || '';
          if (serverSubbed && unfollowLabel) {
            textSpan.textContent = unfollowLabel;
            followBtn.title = unfollowLabel;
            followBtn.setAttribute('aria-label', unfollowLabel);
          } else if (!serverSubbed && followLabel) {
            textSpan.textContent = followLabel;
            followBtn.title = followLabel;
            followBtn.setAttribute('aria-label', followLabel);
          }
        }

        if (typeof window.Swal !== 'undefined') {
          const swalConfig = document.querySelector('[data-swal-config]')?.dataset || {};
          const toastMsg = data.message || (serverSubbed ? (followBtn.dataset.followedMsg || swalConfig.swalFollowed || '') : (followBtn.dataset.unfollowedMsg || swalConfig.swalUnfollowed || ''));
          if (toastMsg) {
            window.Swal.fire({
              icon: 'success',
              title: toastMsg,
              toast: true,
              position: 'top-end',
              showConfirmButton: false,
              timer: 2500
            });
          }
        }
      } catch (_) {
        const swalConfig = document.querySelector('[data-swal-config]');
        const errorText = followBtn.dataset.errorText || swalConfig?.dataset.swalReportFail || '';
        if (typeof window.Swal !== 'undefined' && errorText) {
          window.Swal.fire({
            icon: 'error',
            title: errorText,
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000
          });
        }
      } finally {
        followBtn.disabled = false;
        followBtn.classList.remove('opacity-70');
      }
      return;
    }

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

    const copyShareBtn = e.target.closest('[data-action="copy-share-url"]');
    if (copyShareBtn) {
      e.preventDefault();
      const url = copyShareBtn.dataset.url || window.location.href;
      const copiedMsg = copyShareBtn.dataset.copiedMsg || document.querySelector('[data-swal-config]')?.dataset?.swalCopied || '';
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
        if (typeof window.Swal !== 'undefined' && copiedMsg) {
          window.Swal.fire({
            icon: 'success',
            title: copiedMsg,
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 2500
          });
        }
      } catch (_) {}
      const dropdown = copyShareBtn.closest('.thread-share-dropdown');
      if (dropdown) {
        dropdown.setAttribute('hidden', '');
        const parentBtn = dropdown.closest('.thread-share-wrap')?.querySelector('[data-action="toggle-share-menu"]');
        if (parentBtn) parentBtn.setAttribute('aria-expanded', 'false');
      }
      return;
    }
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
}
