export class ThreadBookmarkActions {
  static getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  }

  static async handleRemoveBookmark(bookmarkBtn) {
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
        cancelButtonText: cancelText || undefined,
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
          'X-CSRF-Token': ThreadBookmarkActions.getCsrfToken(),
        },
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
            timer: 2500,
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
          timer: 3000,
        });
      }
    }
  }

  static async handleToggleBookmark(toggleBookmarkBtn) {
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
          'X-CSRF-Token': ThreadBookmarkActions.getCsrfToken(),
        },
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
          timer: 3000,
        });
      }
    }
  }
}
