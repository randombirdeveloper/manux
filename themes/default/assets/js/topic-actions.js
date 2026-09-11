export function initTopicActions() {
  document.addEventListener('click', async (e) => {
    const bookmarkBtn = e.target.closest('[data-remove-bookmark]');
    if (bookmarkBtn) {
      const threadId = bookmarkBtn.dataset.threadId;
      const confirmText = bookmarkBtn.dataset.confirmText || '';
      const successText = bookmarkBtn.dataset.successText || '';
      const yesText = bookmarkBtn.dataset.yesText || '';
      const cancelText = bookmarkBtn.dataset.cancelText || '';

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

      try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch('/api/v1/threads/' + threadId + '/bookmark', {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': csrfToken
          }
        });

        if (res.ok) {
          const card = bookmarkBtn.closest('[data-bookmark-card]');
          if (card) {
            card.remove();
          }
          const remaining = document.querySelectorAll('[data-bookmark-card]').length;
          const badge = document.querySelector('[data-bookmark-count]');
          if (badge) badge.textContent = String(remaining);

          if (remaining === 0) {
            location.reload();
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
        }
      } catch (_) {}
      return;
    }

    const subBtn = e.target.closest('[data-unfollow-thread]');
    if (subBtn) {
      const threadId = subBtn.dataset.threadId;
      const confirmText = subBtn.dataset.confirmText || '';
      const successText = subBtn.dataset.successText || '';
      const yesText = subBtn.dataset.yesText || '';
      const cancelText = subBtn.dataset.cancelText || '';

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

      try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch('/api/v1/threads/' + threadId + '/subscribe', {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': csrfToken
          }
        });

        if (res.ok) {
          const card = subBtn.closest('[data-subscription-card]');
          if (card) {
            card.remove();
          }
          const remaining = document.querySelectorAll('[data-subscription-card]').length;
          const badge = document.querySelector('[data-subscription-count]');
          if (badge) badge.textContent = String(remaining);

          if (remaining === 0) {
            location.reload();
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
        }
      } catch (_) {}
      return;
    }
  });
}
