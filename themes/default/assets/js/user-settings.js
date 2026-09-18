(() => {
const initUserSettings = (scope = document) => {
  const getSwal = () => {
    if (typeof window !== 'undefined' && typeof window.getSwalDark === 'function') {
      return window.getSwalDark();
    }
    return typeof window !== 'undefined' && typeof Swal !== 'undefined' ? Swal : null;
  };

  const getCsrfToken = () => {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
      || document.querySelector('input[name="csrf_token"]')?.value
      || '';
  };

  const getFallbackError = () => {
    return (scope.querySelector ? scope : document).querySelector('[data-swal-config]')?.dataset?.swalError
      || document.querySelector('[data-swal-config]')?.dataset?.swalError
      || '';
  };

  const getFallbackSuccess = () => {
    return (scope.querySelector ? scope : document).querySelector('[data-swal-config]')?.dataset?.swalSuccess
      || document.querySelector('[data-swal-config]')?.dataset?.swalSuccess
      || '';
  };

  const showToast = (message, icon = 'success') => {
    const finalMsg = message || (icon === 'error' ? getFallbackError() : getFallbackSuccess());
    if (!finalMsg) return;
    const swal = getSwal();
    if (swal) {
      swal.fire({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        icon,
        title: finalMsg,
      });
    }
  };

  const showModal = (options) => {
    const swal = getSwal();
    if (swal) {
      return swal.fire(options);
    }
    return Promise.resolve({ isConfirmed: true });
  };

  const root = scope.querySelector ? scope : document;

  root.querySelectorAll('form[data-ajax-profile-form]').forEach((form) => {
    if (form.dataset.bound === '1') return;
    form.dataset.bound = '1';

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const submitBtn = form.querySelector('button[type="submit"]');
      if (submitBtn) submitBtn.disabled = true;

      const action = form.getAttribute('action') || window.location.pathname;
      const methodInput = form.querySelector('input[name="_method"]');
      const method = (methodInput ? methodInput.value : (form.getAttribute('method') || 'POST')).toUpperCase();
      const formData = new FormData(form);
      const payload = {};
      formData.forEach((value, key) => {
        if (key !== '_method' && key !== 'csrf_token') {
          payload[key] = value;
        }
      });

      const csrf = getCsrfToken();

      try {
        const res = await fetch(action, {
          method,
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-Token': csrf,
          },
          body: JSON.stringify(payload),
        });

        const data = await res.json().catch(() => ({}));

        if (res.ok && (data.success || data.message || !data.error)) {
          showToast(data.message || data.success, 'success');

          if (data.user && typeof data.user.version !== 'undefined') {
            const versionInput = form.querySelector('input[name="version"]');
            if (versionInput) versionInput.value = data.user.version;
          }

          if (form.id === 'password-change-form') {
            form.reset();
          }

          if (form.id === 'email-change-form' && data.pending_email) {
            window.location.reload();
          }
        } else {
          if (res.status === 409) {
            await showModal({
              icon: 'warning',
              title: data.error || data.message || '',
              text: data.message || '',
            });
            window.location.reload();
            return;
          }
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      } finally {
        if (submitBtn) submitBtn.disabled = false;
      }
    });
  });

  const avatarInput = root.querySelector ? root.querySelector('#avatar-file-input') : document.getElementById('avatar-file-input');
  if (avatarInput && avatarInput.dataset.bound !== '1') {
    avatarInput.dataset.bound = '1';
    avatarInput.addEventListener('change', async () => {
      if (!avatarInput.files || avatarInput.files.length === 0) return;
      const file = avatarInput.files[0];
      const formData = new FormData();
      formData.append('avatar', file);
      formData.append('csrf_token', getCsrfToken());

      const form = avatarInput.closest('form') || document.getElementById('avatar-upload-form');
      const uploadEndpoint = form?.getAttribute('action') || avatarInput.dataset.endpoint || '';
      if (!uploadEndpoint) return;

      try {
        const res = await fetch(uploadEndpoint, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
          body: formData,
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
          if (data.avatar_url) {
            const preview = document.getElementById('appearance-avatar-preview');
            const fallback = document.getElementById('appearance-avatar-fallback');
            if (preview) {
              preview.src = data.avatar_url;
              preview.classList.remove('hidden');
            }
            if (fallback) fallback.classList.add('hidden');
          }
          setTimeout(() => window.location.reload(), 800);
        } else {
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  }

  const btnRemoveAvatar = root.querySelector ? root.querySelector('#btn-remove-avatar') : document.getElementById('btn-remove-avatar');
  if (btnRemoveAvatar && btnRemoveAvatar.dataset.bound !== '1') {
    btnRemoveAvatar.dataset.bound = '1';
    btnRemoveAvatar.addEventListener('click', async (e) => {
      e.preventDefault();
      const confirmText = btnRemoveAvatar.dataset.confirm || '';
      const yesText = btnRemoveAvatar.dataset.swalConfirmYes || '';
      const noText = btnRemoveAvatar.dataset.swalConfirmNo || '';

      const result = await showModal({
        icon: 'warning',
        title: confirmText,
        showCancelButton: true,
        confirmButtonText: yesText,
        cancelButtonText: noText,
      });

      if (!result.isConfirmed) return;

      const endpoint = btnRemoveAvatar.dataset.endpoint || '';
      if (!endpoint) return;

      try {
        const res = await fetch(endpoint, {
          method: 'DELETE',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
          setTimeout(() => window.location.reload(), 600);
        } else {
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  }

  root.querySelectorAll('.cover-gradient-preset-btn').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';

    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const presetKey = btn.dataset.presetKey;
      const previewBox = document.getElementById('cover-preview-box');

      if (previewBox && presetKey) {
        previewBox.dataset.gradient = presetKey;
        previewBox.dataset.coverType = 'gradient';
        const imgWrap = document.getElementById('appearance-cover-img-wrap');
        if (imgWrap) imgWrap.classList.add('hidden');
      }

      root.querySelectorAll('.cover-gradient-preset-btn').forEach((b) => {
        b.classList.remove('border-primary', 'shadow-lg', 'scale-105');
        b.classList.add('border-transparent');
        const badge = b.querySelector('span');
        if (badge) badge.remove();
      });

      btn.classList.remove('border-transparent');
      btn.classList.add('border-primary', 'shadow-lg', 'scale-105');
      const dot = document.createElement('span');
      dot.className = 'absolute top-1 right-1 w-2.5 h-2.5 rounded-full bg-primary ring-2 ring-white';
      btn.appendChild(dot);

      const endpoint = btn.dataset.endpoint || '';
      if (!endpoint) return;

      try {
        const res = await fetch(endpoint, {
          method: 'PUT',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
          body: JSON.stringify({
            cover_type: 'gradient',
            cover_gradient: presetKey,
          }),
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
        } else {
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  });

  const coverInput = root.querySelector ? root.querySelector('#cover-file-input') : document.getElementById('cover-file-input');
  if (coverInput && coverInput.dataset.bound !== '1') {
    coverInput.dataset.bound = '1';
    coverInput.addEventListener('change', async () => {
      if (!coverInput.files || coverInput.files.length === 0) return;
      const file = coverInput.files[0];
      const formData = new FormData();
      formData.append('cover', file);
      formData.append('csrf_token', getCsrfToken());

      const form = coverInput.closest('form') || document.getElementById('cover-upload-form');
      const uploadEndpoint = form?.getAttribute('action') || coverInput.dataset.endpoint || '';
      if (!uploadEndpoint) return;

      try {
        const res = await fetch(uploadEndpoint, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
          body: formData,
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
          setTimeout(() => window.location.reload(), 800);
        } else {
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  }

  const btnRemoveCover = root.querySelector ? root.querySelector('#btn-remove-cover') : document.getElementById('btn-remove-cover');
  if (btnRemoveCover && btnRemoveCover.dataset.bound !== '1') {
    btnRemoveCover.dataset.bound = '1';
    btnRemoveCover.addEventListener('click', async (e) => {
      e.preventDefault();
      const confirmText = btnRemoveCover.dataset.confirm || '';
      const yesText = btnRemoveCover.dataset.swalConfirmYes || '';
      const noText = btnRemoveCover.dataset.swalConfirmNo || '';

      const result = await showModal({
        icon: 'warning',
        title: confirmText,
        showCancelButton: true,
        confirmButtonText: yesText,
        cancelButtonText: noText,
      });

      if (!result.isConfirmed) return;

      const endpoint = btnRemoveCover.dataset.endpoint || '';
      if (!endpoint) return;

      try {
        const res = await fetch(endpoint, {
          method: 'DELETE',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
          setTimeout(() => window.location.reload(), 600);
        } else {
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  }

  const btnResendEmail = root.querySelector ? root.querySelector('#btn-resend-email-change') : document.getElementById('btn-resend-email-change');
  if (btnResendEmail && btnResendEmail.dataset.bound !== '1') {
    btnResendEmail.dataset.bound = '1';
    btnResendEmail.addEventListener('click', async (e) => {
      e.preventDefault();
      btnResendEmail.disabled = true;

      const endpoint = btnResendEmail.dataset.endpoint || '';
      if (!endpoint) return;

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
          let seconds = 60;
          const origText = btnResendEmail.innerHTML;
          const interval = setInterval(() => {
            seconds--;
            btnResendEmail.innerText = `(${seconds}s)`;
            if (seconds <= 0) {
              clearInterval(interval);
              btnResendEmail.innerHTML = origText;
              btnResendEmail.disabled = false;
            }
          }, 1000);
        } else {
          showToast(data.error || data.message, 'error');
          btnResendEmail.disabled = false;
        }
      } catch (err) {
        showToast(err.message, 'error');
        btnResendEmail.disabled = false;
      }
    });
  }

  const btnCancelEmail = root.querySelector ? root.querySelector('#btn-cancel-email-change') : document.getElementById('btn-cancel-email-change');
  if (btnCancelEmail && btnCancelEmail.dataset.bound !== '1') {
    btnCancelEmail.dataset.bound = '1';
    btnCancelEmail.addEventListener('click', async (e) => {
      e.preventDefault();
      const confirmText = btnCancelEmail.dataset.confirm || '';
      const yesText = btnCancelEmail.dataset.swalConfirmYes || '';
      const noText = btnCancelEmail.dataset.swalConfirmNo || '';

      const result = await showModal({
        icon: 'question',
        title: confirmText,
        showCancelButton: true,
        confirmButtonText: yesText,
        cancelButtonText: noText,
      });

      if (!result.isConfirmed) return;

      const endpoint = btnCancelEmail.dataset.endpoint || '';
      if (!endpoint) return;

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
          setTimeout(() => window.location.reload(), 600);
        } else {
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  }

  root.querySelectorAll('[data-action="friend-accept"]').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';

    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const userId = btn.dataset.userId;
      const endpoint = btn.dataset.endpoint || (userId ? ['/api', 'v1', 'social', 'friends', userId, 'accept'].join('/') : '');
      if (!endpoint) return;

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
          const row = document.getElementById(`pending-req-${userId}`);
          if (row) row.remove();
          const pendingSection = document.getElementById('pending-friends-section');
          const remaining = document.querySelectorAll('#pending-requests-list .profile-item-card');
          if (pendingSection && remaining.length === 0) {
            pendingSection.remove();
          }
          const pendingBadge = document.querySelector('[data-pending-friend-count]');
          if (pendingBadge) {
            const c = parseInt(pendingBadge.textContent || '1', 10) - 1;
            if (c <= 0) pendingBadge.remove();
            else pendingBadge.textContent = String(c);
          }
          setTimeout(() => window.location.reload(), 600);
        } else {
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  });

  root.querySelectorAll('[data-action="friend-reject"]').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';

    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const userId = btn.dataset.userId;
      const endpoint = btn.dataset.endpoint || (userId ? ['/api', 'v1', 'social', 'friends', userId, 'reject'].join('/') : '');
      if (!endpoint) return;

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
          const row = document.getElementById(`pending-req-${userId}`);
          if (row) row.remove();
          const pendingSection = document.getElementById('pending-friends-section');
          const remaining = document.querySelectorAll('#pending-requests-list .profile-item-card');
          if (pendingSection && remaining.length === 0) {
            pendingSection.remove();
          }
          const pendingBadge = document.querySelector('[data-pending-friend-count]');
          if (pendingBadge) {
            const c = parseInt(pendingBadge.textContent || '1', 10) - 1;
            if (c <= 0) pendingBadge.remove();
            else pendingBadge.textContent = String(c);
          }
        } else {
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  });

  root.querySelectorAll('[data-action="friend-remove"]').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';

    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const userId = btn.dataset.userId;
      const endpoint = btn.dataset.endpoint || (userId ? ['/api', 'v1', 'social', 'friends', userId, 'remove'].join('/') : '');
      if (!endpoint) return;

      const confirmText = btn.dataset.confirm || '';
      const yesText = btn.dataset.swalConfirmYes || '';
      const noText = btn.dataset.swalConfirmNo || '';

      const result = await showModal({
        icon: 'warning',
        title: confirmText,
        showCancelButton: true,
        confirmButtonText: yesText,
        cancelButtonText: noText,
      });

      if (!result.isConfirmed) return;

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
          const row = document.getElementById(`friend-item-${userId}`);
          if (row) row.remove();
          const badge = document.getElementById('friends-count-badge');
          if (badge) {
            const c = Math.max(0, parseInt(badge.textContent || '0', 10) - 1);
            badge.textContent = String(c);
          }
          const remaining = document.querySelectorAll('#friends-list-container .profile-item-card');
          if (remaining.length === 0) {
            const emptyState = document.getElementById('friends-empty-state');
            if (emptyState) emptyState.classList.remove('hidden');
          }
        } else {
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  });
};

if (typeof window !== 'undefined') {
  window.initUserSettings = initUserSettings;
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initUserSettings());
  } else {
    initUserSettings();
  }

  document.addEventListener('htmx:afterSwap', (event) => {
    initUserSettings(event.detail?.target instanceof Element ? event.detail.target : document);
  });

  document.addEventListener('htmx:afterSettle', (event) => {
    initUserSettings(event.detail?.target instanceof Element ? event.detail.target : document);
  });

  document.addEventListener('htmx:historyRestore', () => {
    initUserSettings();
  });
}
})();
