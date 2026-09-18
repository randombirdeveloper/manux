(() => {
const initProfileSocial = (scope = document) => {
  if (typeof window !== 'undefined' && window.location.hash === '#tab-settings') {
    const manageLink = (scope.querySelector ? scope : document).querySelector('a[data-action="manage-profile"]');
    if (manageLink && manageLink.getAttribute('href')) {
      window.location.replace(manageLink.getAttribute('href'));
      return;
    }
  }

  const getSwal = () => {
    if (typeof window !== 'undefined' && typeof window.getSwalDark === 'function') {
      return window.getSwalDark();
    }
    return typeof window !== 'undefined' && typeof Swal !== 'undefined' ? Swal : null;
  };

  const getFallbackError = () => {
    return (scope.querySelector ? scope : document).querySelector('[data-swal-config]')?.dataset?.swalError || document.querySelector('[data-swal-config]')?.dataset?.swalError || '';
  };

  const showToast = (message, icon = 'success') => {
    const finalMsg = message || (icon === 'error' ? getFallbackError() : '');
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

  const root = scope.querySelector ? scope : document;

  root.querySelectorAll('[data-action="follow-toggle"]').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';

    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const userId = btn.dataset.userId;
      const wasFollowing = btn.dataset.following === '1';
      const willFollow = !wasFollowing;
      const followTpl = window.__appConfig?.api?.socialFollowTemplate || '';
      const unfollowTpl = window.__appConfig?.api?.socialUnfollowTemplate || '';
      const endpoint = wasFollowing ? unfollowTpl.replace(':id', encodeURIComponent(userId)) : followTpl.replace(':id', encodeURIComponent(userId));
      if (!endpoint) return;
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      const countEl = document.querySelector('[data-follower-count]');
      const prevCount = countEl ? parseInt(countEl.textContent || '0', 10) : 0;
      const labelSpan = btn.querySelector('.social-btn-label');
      const iconEl = btn.querySelector('i');

      btn.dataset.following = willFollow ? '1' : '0';
      if (willFollow) {
        if (labelSpan) labelSpan.textContent = btn.dataset.textUnfollow || '';
        btn.classList.remove('btn--primary');
        btn.classList.add('btn--outline');
        if (iconEl) iconEl.className = 'fa-solid fa-user-minus mr-1.5';
        if (countEl) countEl.textContent = String(prevCount + 1);
      } else {
        if (labelSpan) labelSpan.textContent = btn.dataset.textFollow || '';
        btn.classList.remove('btn--outline');
        btn.classList.add('btn--primary');
        if (iconEl) iconEl.className = 'fa-solid fa-user-plus mr-1.5';
        if (countEl) countEl.textContent = String(Math.max(0, prevCount - 1));
      }

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
        });

        const data = await res.json();
        if (res.ok && data.success) {
          btn.dataset.following = data.following ? '1' : '0';
          if (countEl && typeof data.follower_count !== 'undefined') {
            countEl.textContent = data.follower_count;
          }
          showToast(data.message || '', 'success');
        } else {
          throw new Error(data.error || data.message || '');
        }
      } catch (err) {
        btn.dataset.following = wasFollowing ? '1' : '0';
        if (wasFollowing) {
          if (labelSpan) labelSpan.textContent = btn.dataset.textUnfollow || '';
          btn.classList.remove('btn--primary');
          btn.classList.add('btn--outline');
          if (iconEl) iconEl.className = 'fa-solid fa-user-minus mr-1.5';
        } else {
          if (labelSpan) labelSpan.textContent = btn.dataset.textFollow || '';
          btn.classList.remove('btn--outline');
          btn.classList.add('btn--primary');
          if (iconEl) iconEl.className = 'fa-solid fa-user-plus mr-1.5';
        }
        if (countEl) countEl.textContent = String(prevCount);
        showToast(btn.dataset.errorText || '', 'error');
      }
    });
  });

  root.querySelectorAll('[data-action="friend-request"]').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';

    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const userId = btn.dataset.userId;
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      try {
        btn.disabled = true;
        const tpl = window.__appConfig?.api?.socialFriendRequestTemplate || '';
        const endpoint = btn.dataset.endpoint || (tpl ? tpl.replace(':id', encodeURIComponent(userId)) : '');
        if (!endpoint) return;
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
        });

        const data = await res.json();
        if (res.ok && data.success) {
          const labelSpan = btn.querySelector('.social-btn-label');
          if (labelSpan) labelSpan.textContent = btn.dataset.textPending || '';
          btn.classList.remove('btn--primary');
          btn.classList.add('btn--ghost');
          showToast(data.message || '', 'success');
        } else {
          showToast(data.error || data.message || '', 'error');
          btn.disabled = false;
        }
      } catch (err) {
        showToast(btn.dataset.errorText || '', 'error');
        btn.disabled = false;
      }
    });
  });

  root.querySelectorAll('[data-action="friend-accept"]').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';

    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const requestId = btn.dataset.requestId;
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      try {
        btn.disabled = true;
        const tpl = window.__appConfig?.api?.socialFriendAcceptTemplate || '';
        const endpoint = btn.dataset.endpoint || (tpl ? tpl.replace(':id', encodeURIComponent(requestId)) : '');
        if (!endpoint) return;
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
        });

        const data = await res.json();
        if (res.ok && data.success) {
          const item = btn.closest('.profile-request-item');
          if (item) {
            item.remove();
          } else if (btn.closest('.profile-header__actions')) {
            window.location.reload();
          }
          showToast(data.message || '', 'success');
        } else {
          showToast(data.error || data.message || '', 'error');
          btn.disabled = false;
        }
      } catch (err) {
        showToast(btn.dataset.errorText || '', 'error');
        btn.disabled = false;
      }
    });
  });

  root.querySelectorAll('[data-action="friend-reject"]').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';

    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const requestId = btn.dataset.requestId;
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      try {
        btn.disabled = true;
        const tpl = window.__appConfig?.api?.socialFriendRejectTemplate || '';
        const endpoint = btn.dataset.endpoint || (tpl ? tpl.replace(':id', encodeURIComponent(requestId)) : '');
        if (!endpoint) return;
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
        });

        const data = await res.json();
        if (res.ok && data.success) {
          const item = btn.closest('.profile-request-item');
          if (item) {
            item.remove();
          } else {
            window.location.reload();
          }
          showToast(data.message || '', 'info');
        } else {
          showToast(data.error || data.message || '', 'error');
          btn.disabled = false;
        }
      } catch (err) {
        showToast(btn.dataset.errorText || '', 'error');
        btn.disabled = false;
      }
    });
  });

  root.querySelectorAll('[data-action="friend-remove"]').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';

    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const userId = btn.dataset.userId;
      const confirmText = btn.dataset.confirmText || document.querySelector('[data-swal-config]')?.dataset?.swalWarning || '';
      const swal = getSwal();

      if (swal) {
        const result = await swal.fire({
          title: confirmText,
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#eb1536',
          cancelButtonColor: '#374151',
          confirmButtonText: btn.dataset.confirmYes || document.querySelector('[data-swal-config]')?.dataset?.swalConfirmYes || '',
          cancelButtonText: btn.dataset.confirmNo || document.querySelector('[data-swal-config]')?.dataset?.swalCancel || '',
        });
        if (!result.isConfirmed) {
          return;
        }
      }

      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      try {
        btn.disabled = true;
        const tpl = window.__appConfig?.api?.socialFriendRemoveTemplate || '';
        const endpoint = btn.dataset.endpoint || (tpl ? tpl.replace(':id', encodeURIComponent(userId)) : '');
        if (!endpoint) return;
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
        });

        const data = await res.json();
        if (res.ok && data.success) {
          showToast(data.message || '', 'success');
          setTimeout(() => window.location.reload(), 800);
        } else {
          showToast(data.error || data.message || '', 'error');
          btn.disabled = false;
        }
      } catch (err) {
        showToast(btn.dataset.errorText || '', 'error');
        btn.disabled = false;
      }
    });
  });

  const privacyForm = root.querySelector ? root.querySelector('#profile-privacy-form') : document.getElementById('profile-privacy-form');
  if (privacyForm && privacyForm.dataset.bound !== '1') {
    privacyForm.dataset.bound = '1';
    privacyForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const formData = new FormData(privacyForm);
      const payload = {
        dm_privacy: formData.get('dm_privacy'),
        birthday_visibility: formData.get('birthday_visibility'),
        friends_visibility: formData.get('friends_visibility'),
        show_profile_visitors: formData.get('show_profile_visitors') ? 1 : 0,
      };

      const birthdayVal = formData.get('birthday');
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      try {
        const submitBtn = privacyForm.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.disabled = true;

        const privacyEndpoint = window.__appConfig?.api?.socialPrivacy || '';
        if (!privacyEndpoint) return;
        const res = await fetch(privacyEndpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
          body: JSON.stringify(payload),
        });

        if (birthdayVal !== null) {
          const birthdayEndpoint = window.__appConfig?.api?.socialBirthday || '';
          if (birthdayEndpoint) {
            await fetch(birthdayEndpoint, {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken,
              },
              body: JSON.stringify({ birthday: birthdayVal }),
            });
          }
        }

        const data = await res.json();
        if (res.ok && data.success) {
          showToast(data.message || '', 'success');
        } else {
          showToast(data.error || data.message || '', 'error');
        }
        if (submitBtn) submitBtn.disabled = false;
      } catch (err) {
        showToast(privacyForm.dataset.errorText || '', 'error');
        const submitBtn = privacyForm.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.disabled = false;
      }
    });
  }

  const btnToggleCover = root.querySelector ? root.querySelector('#btn-toggle-cover-picker') : document.getElementById('btn-toggle-cover-picker');
  const btnCloseCover = root.querySelector ? root.querySelector('#btn-close-cover-picker') : document.getElementById('btn-close-cover-picker');
  const coverPanel = root.querySelector ? root.querySelector('#profile-cover-picker-panel') : document.getElementById('profile-cover-picker-panel');
  const btnRemoveCustomCover = root.querySelector ? root.querySelector('#btn-remove-custom-cover') : document.getElementById('btn-remove-custom-cover');

  if (btnToggleCover && coverPanel && btnToggleCover.dataset.bound !== '1') {
    btnToggleCover.dataset.bound = '1';
    btnToggleCover.addEventListener('click', () => {
      const isHidden = coverPanel.classList.toggle('hidden');
      btnToggleCover.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
    });
  }

  if (btnCloseCover && coverPanel && btnCloseCover.dataset.bound !== '1') {
    btnCloseCover.dataset.bound = '1';
    btnCloseCover.addEventListener('click', () => {
      coverPanel.classList.add('hidden');
      if (btnToggleCover) {
        btnToggleCover.setAttribute('aria-expanded', 'false');
      }
    });
  }

  const gradientItems = root.querySelectorAll('.gradient-picker-item');
  gradientItems.forEach((item) => {
    if (item.dataset.bound === '1') return;
    item.dataset.bound = '1';

    item.addEventListener('click', async () => {
      const gradientKey = item.dataset.gradientKey;
      if (!gradientKey) return;
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      try {
        const coverEndpoint = window.__appConfig?.api?.socialCover || '';
        if (!coverEndpoint) return;
        const res = await fetch(coverEndpoint, {
          method: 'PUT',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
          body: JSON.stringify({
            cover_type: 'gradient',
            cover_gradient: gradientKey,
          }),
        });

        const data = await res.json();
        if (res.ok && data.success) {
          const currentBanner = root.querySelector ? root.querySelector('#profile-cover-banner') : document.getElementById('profile-cover-banner');
          if (currentBanner) {
            currentBanner.dataset.gradient = data.cover_gradient || gradientKey;
            currentBanner.dataset.coverType = 'gradient';
          }
          gradientItems.forEach((el) => el.classList.remove('is-active'));
          item.classList.add('is-active');
          if (btnRemoveCustomCover) {
            btnRemoveCustomCover.classList.add('hidden');
          }
          showToast(data.message || '', 'success');
        } else {
          showToast(data.error || data.message || '', 'error');
        }
      } catch (err) {
        showToast('', 'error');
      }
    });
  });

  if (btnRemoveCustomCover && btnRemoveCustomCover.dataset.bound !== '1') {
    btnRemoveCustomCover.dataset.bound = '1';
    btnRemoveCustomCover.addEventListener('click', async () => {
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      try {
        btnRemoveCustomCover.disabled = true;
        const coverEndpoint = window.__appConfig?.api?.socialCover || '';
        if (!coverEndpoint) return;
        const res = await fetch(coverEndpoint, {
          method: 'PUT',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
          body: JSON.stringify({
            cover_type: 'gradient',
            cover_gradient: 'sunset_blaze',
          }),
        });

        const data = await res.json();
        if (res.ok && data.success) {
          const currentBanner = root.querySelector ? root.querySelector('#profile-cover-banner') : document.getElementById('profile-cover-banner');
          if (currentBanner) {
            currentBanner.dataset.gradient = 'sunset_blaze';
            currentBanner.dataset.coverType = 'gradient';
          }
          gradientItems.forEach((el) => {
            if (el.dataset.gradientKey === 'sunset_blaze') {
              el.classList.add('is-active');
            } else {
              el.classList.remove('is-active');
            }
          });
          btnRemoveCustomCover.classList.add('hidden');
          showToast(data.message || '', 'success');
        } else {
          showToast(data.error || data.message || '', 'error');
        }
      } catch (err) {
        showToast('', 'error');
      } finally {
        btnRemoveCustomCover.disabled = false;
      }
    });
  }

  const coverInput = root.querySelector ? root.querySelector('#profile-cover-input') : document.getElementById('profile-cover-input');
  if (coverInput && coverInput.dataset.bound !== '1') {
    coverInput.dataset.bound = '1';
    coverInput.addEventListener('change', async () => {
      const file = coverInput.files?.[0];
      if (!file) return;

      const formData = new FormData();
      formData.append('cover', file);
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      try {
        const coverUploadEndpoint = window.__appConfig?.api?.socialCoverUpload || '';
        if (!coverUploadEndpoint) return;
        const res = await fetch(coverUploadEndpoint, {
          method: 'POST',
          headers: {
            'X-CSRF-Token': csrfToken,
          },
          body: formData,
        });

        const data = await res.json();
        if (res.ok && data.success) {
          const currentBanner = root.querySelector ? root.querySelector('#profile-cover-banner') : document.getElementById('profile-cover-banner');
          const currentImg = root.querySelector ? root.querySelector('#profile-cover-img') : document.getElementById('profile-cover-img');
          if (currentBanner) {
            currentBanner.dataset.coverType = 'image';
          }
          if (currentImg && data.cover_url) {
            currentImg.src = data.cover_url;
          }
          gradientItems.forEach((el) => el.classList.remove('is-active'));
          if (btnRemoveCustomCover) {
            btnRemoveCustomCover.classList.remove('hidden');
          }
          showToast(data.message || '', 'success');
        } else {
          showToast(data.error || data.message || '', 'error');
        }
      } catch (err) {
        showToast('', 'error');
      } finally {
        coverInput.value = '';
      }
    });
  }

  const avatarInput = root.querySelector ? root.querySelector('#profile-avatar-input') : document.getElementById('profile-avatar-input');
  const avatarImg = root.querySelector ? root.querySelector('#profile-avatar-img') : document.getElementById('profile-avatar-img');
  const avatarFallback = root.querySelector ? root.querySelector('#profile-avatar-fallback') : document.getElementById('profile-avatar-fallback');

  if (avatarInput && avatarInput.dataset.bound !== '1') {
    avatarInput.dataset.bound = '1';
    avatarInput.addEventListener('change', async () => {
      const file = avatarInput.files?.[0];
      if (!file) return;

      const formData = new FormData();
      formData.append('avatar', file);
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      try {
        const avatarUploadEndpoint = window.__appConfig?.api?.socialAvatarUpload || '';
        if (!avatarUploadEndpoint) return;
        const res = await fetch(avatarUploadEndpoint, {
          method: 'POST',
          headers: {
            'X-CSRF-Token': csrfToken,
          },
          body: formData,
        });

        const data = await res.json();
        if (res.ok && data.success) {
          if (avatarImg && data.avatar_url) {
            avatarImg.src = data.avatar_url;
            avatarImg.classList.remove('hidden');
          }
          if (avatarFallback) {
            avatarFallback.classList.add('hidden');
          }
          const navAvatar = document.querySelector('.navbar .avatar img');
          if (navAvatar && data.avatar_url) {
            navAvatar.src = data.avatar_url;
          }
          showToast(data.message || '', 'success');
        } else {
          showToast(data.error || data.message || '', 'error');
        }
      } catch (err) {
        showToast('', 'error');
      } finally {
        avatarInput.value = '';
      }
    });
  }
};

if (typeof window !== 'undefined') {
  window.initProfileSocial = initProfileSocial;
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initProfileSocial());
  } else {
    initProfileSocial();
  }

  document.addEventListener('htmx:afterSwap', (event) => {
    initProfileSocial(event.detail?.target instanceof Element ? event.detail.target : document);
  });

  document.addEventListener('htmx:afterSettle', (event) => {
    initProfileSocial(event.detail?.target instanceof Element ? event.detail.target : document);
  });

  document.addEventListener('htmx:historyRestore', () => {
    initProfileSocial();
  });
}
})();
