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
        card.style.transition = 'opacity 0.2s ease, transform 0.2s ease';
        card.style.opacity = '0.3';
        card.style.pointerEvents = 'none';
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
          card.style.opacity = '1';
          card.style.pointerEvents = 'auto';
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
        card.style.transition = 'opacity 0.2s ease, transform 0.2s ease';
        card.style.opacity = '0.3';
        card.style.pointerEvents = 'none';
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
          card.style.opacity = '1';
          card.style.pointerEvents = 'auto';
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

    const toggleSubBtn = e.target.closest('[data-toggle-subscribe]');
    if (toggleSubBtn) {
      const threadId = toggleSubBtn.dataset.threadId;
      const icon = toggleSubBtn.querySelector('i');
      const wasSubbed = toggleSubBtn.classList.contains('active') || icon?.classList.contains('fa-solid');
      const swalConfig = document.querySelector('[data-swal-config]');
      const errorText = toggleSubBtn.dataset.errorText || swalConfig?.dataset.swalReportFail || '';

      toggleSubBtn.classList.toggle('active', !wasSubbed);
      if (icon) {
        icon.classList.toggle('fa-solid', !wasSubbed);
        icon.classList.toggle('fa-regular', wasSubbed);
        icon.classList.toggle('text-primary', !wasSubbed);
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

        if (!res.ok) {
          throw new Error();
        }
      } catch (_) {
        toggleSubBtn.classList.toggle('active', wasSubbed);
        if (icon) {
          icon.classList.toggle('fa-solid', wasSubbed);
          icon.classList.toggle('fa-regular', !wasSubbed);
          icon.classList.toggle('text-primary', wasSubbed);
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
  });
}
