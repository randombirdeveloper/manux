export class AvatarUpload {
  constructor(showToast) {
    this.showToast = showToast;
  }

  setup(root) {
    const avatarInput = root.querySelector ? root.querySelector('#profile-avatar-input') : document.getElementById('profile-avatar-input');
    const avatarImg = root.querySelector ? root.querySelector('#profile-avatar-img') : document.getElementById('profile-avatar-img');
    const avatarFallback = root.querySelector ? root.querySelector('#profile-avatar-fallback') : document.getElementById('profile-avatar-fallback');

    if (avatarImg && !avatarImg.__errorBound) {
      avatarImg.__errorBound = true;
      if (avatarImg.complete && avatarImg.naturalWidth === 0 && avatarImg.src) {
        avatarImg.classList.add('hidden');
        if (avatarFallback) avatarFallback.classList.remove('hidden');
      } else {
        avatarImg.addEventListener('error', () => {
          avatarImg.classList.add('hidden');
          if (avatarFallback) avatarFallback.classList.remove('hidden');
        });
      }
    }

    if (avatarInput && avatarInput.dataset.bound !== '1') {
      avatarInput.dataset.bound = '1';
      avatarInput.addEventListener('change', async () => {
        const file = avatarInput.files?.[0];
        if (!file) return;

        const formData = new FormData();
        formData.append('avatar', file);
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        try {
          const avatarUploadEndpoint = window.__appConfig?.api?.socialAvatarUpload || avatarInput.dataset.uploadUrl || '';
          if (!avatarUploadEndpoint) return;
          const res = await fetch(avatarUploadEndpoint, {
            method: 'POST',
            headers: { 'X-CSRF-Token': csrfToken },
            body: formData,
          });

          const data = await res.json().catch(() => ({}));
          if (res.ok && data.success) {
            if (avatarImg && data.avatar_url) {
              avatarImg.src = data.avatar_url;
              avatarImg.classList.remove('hidden');
            }
            if (avatarFallback) avatarFallback.classList.add('hidden');
            this.showToast(data.message || '', 'success');
          } else {
            this.showToast(data.error || data.message || '', 'error');
          }
        } catch (err) {
          this.showToast('', 'error');
        } finally {
          avatarInput.value = '';
        }
      });
    }
  }
}
