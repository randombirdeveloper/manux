export class ThreadSubscriptionActions {
  static getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  }

  static async handleUnfollowThread(subBtn) {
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
        cancelButtonText: cancelText || undefined,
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
          'X-CSRF-Token': ThreadSubscriptionActions.getCsrfToken(),
        },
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
            timer: 2500,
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
          timer: 3000,
        });
      }
    }
  }

  static async handleFollowToggle(followBtn) {
    const threadId = followBtn.dataset.threadId;
    if (!threadId) return;

    const icon = followBtn.querySelector('i');
    const textSpan = followBtn.querySelector('span');
    const isSubbed = followBtn.dataset.subscribed === 'true' || followBtn.classList.contains('is-active') || followBtn.classList.contains('active') || icon?.classList.contains('fa-solid');
    const nextSubbed = !isSubbed;

    followBtn.disabled = true;
    followBtn.classList.add('opacity-70');

    try {
      const sTpl = followBtn.dataset.subscribeUrl || window.__appConfig?.api?.threadSubscribeTemplate || '';
      if (!sTpl) return;
      const url = sTpl.replace(':id', encodeURIComponent(threadId));
      const res = await fetch(url, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'X-CSRF-Token': ThreadSubscriptionActions.getCsrfToken(),
        },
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
            timer: 2500,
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
          timer: 3000,
        });
      }
    } finally {
      followBtn.disabled = false;
      followBtn.classList.remove('opacity-70');
    }
  }
}
