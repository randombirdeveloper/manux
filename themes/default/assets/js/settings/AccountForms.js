import { getCsrfToken, showToast, showModal } from './ToastModalHelper.js';

export const setupProfileForms = (root, scope) => {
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
          showToast(data.message || data.success, 'success', scope);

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
          showToast(data.error || data.message, 'error', scope);
        }
      } catch (err) {
        showToast(err.message, 'error', scope);
      } finally {
        if (submitBtn) submitBtn.disabled = false;
      }
    });
  });
};

export const setupAvatarUploadAndRemoval = (root, scope) => {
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
          showToast(data.message, 'success', scope);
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
          showToast(data.error || data.message, 'error', scope);
        }
      } catch (err) {
        showToast(err.message, 'error', scope);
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
          showToast(data.message, 'success', scope);
          setTimeout(() => window.location.reload(), 600);
        } else {
          showToast(data.error || data.message, 'error', scope);
        }
      } catch (err) {
        showToast(err.message, 'error', scope);
      }
    });
  }
};

export const setupCoverUploadAndRemoval = (root, scope) => {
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
          showToast(data.message, 'success', scope);
          setTimeout(() => window.location.reload(), 800);
        } else {
          showToast(data.error || data.message, 'error', scope);
        }
      } catch (err) {
        showToast(err.message, 'error', scope);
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
          showToast(data.message, 'success', scope);
          setTimeout(() => window.location.reload(), 600);
        } else {
          showToast(data.error || data.message, 'error', scope);
        }
      } catch (err) {
        showToast(err.message, 'error', scope);
      }
    });
  }
};
