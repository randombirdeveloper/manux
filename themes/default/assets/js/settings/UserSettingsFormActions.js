import { UserSettingsDomUtils } from './UserSettingsDomUtils.js';

export class UserSettingsFormActions {
  static init(root, scope) {
    UserSettingsFormActions.initAjaxForms(root, scope);
    UserSettingsFormActions.initUploads(root, scope);
    UserSettingsFormActions.initDeletes(root, scope);
    UserSettingsFormActions.initEmailButtons(root, scope);
    UserSettingsFormActions.initFriendActions(root, scope);
  }

  static initAjaxForms(root, scope) {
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
          if (key !== '_method' && key !== 'csrf_token') payload[key] = value;
        });

        try {
          const res = await fetch(action, {
            method,
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-Token': UserSettingsDomUtils.getCsrfToken(),
            },
            body: JSON.stringify(payload),
          });
          const data = await res.json().catch(() => ({}));
          if (res.ok && (data.success || data.message || !data.error)) {
            UserSettingsDomUtils.showToast(data.message || data.success, 'success', scope);
            if (data.user && typeof data.user.version !== 'undefined') {
              const v = form.querySelector('input[name="version"]');
              if (v) v.value = data.user.version;
            }
            if (form.id === 'password-change-form') form.reset();
            if (form.id === 'email-change-form' && data.pending_email) window.location.reload();
          } else {
            if (res.status === 409) {
              await UserSettingsDomUtils.showModal({ icon: 'warning', title: data.error || data.message || '', text: data.message || '' });
              window.location.reload();
              return;
            }
            UserSettingsDomUtils.showToast(data.error || data.message, 'error', scope);
          }
        } catch (err) {
          UserSettingsDomUtils.showToast(err.message, 'error', scope);
        } finally {
          if (submitBtn) submitBtn.disabled = false;
        }
      });
    });
  }

  static initUploads(root, scope) {
    const bindUpload = (inputId) => {
      const input = root.querySelector ? root.querySelector(`#${inputId}`) : document.getElementById(inputId);
      if (input && input.dataset.bound !== '1') {
        input.dataset.bound = '1';
        input.addEventListener('change', async () => {
          if (!input.files || input.files.length === 0) return;
          const formData = new FormData();
          formData.append(inputId.includes('avatar') ? 'avatar' : 'cover', input.files[0]);
          formData.append('csrf_token', UserSettingsDomUtils.getCsrfToken());
          const endpoint = input.closest('form')?.getAttribute('action') || input.dataset.endpoint || '';
          if (!endpoint) return;
          try {
            const res = await fetch(endpoint, {
              method: 'POST',
              headers: { 'Accept': 'application/json', 'X-CSRF-Token': UserSettingsDomUtils.getCsrfToken() },
              body: formData,
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.success) {
              UserSettingsDomUtils.showToast(data.message, 'success', scope);
              setTimeout(() => window.location.reload(), 800);
            } else {
              UserSettingsDomUtils.showToast(data.error || data.message, 'error', scope);
            }
          } catch (err) {
            UserSettingsDomUtils.showToast(err.message, 'error', scope);
          }
        });
      }
    };
    bindUpload('avatar-file-input');
    bindUpload('cover-file-input');
  }

  static initDeletes(root, scope) {
    const bindDelete = (btnId) => {
      const btn = root.querySelector ? root.querySelector(`#${btnId}`) : document.getElementById(btnId);
      if (btn && btn.dataset.bound !== '1') {
        btn.dataset.bound = '1';
        btn.addEventListener('click', async (e) => {
          e.preventDefault();
          const result = await UserSettingsDomUtils.showModal({
            icon: 'warning',
            title: btn.dataset.confirm || '',
            showCancelButton: true,
            confirmButtonText: btn.dataset.swalConfirmYes || '',
            cancelButtonText: btn.dataset.swalConfirmNo || '',
          });
          if (!result.isConfirmed) return;
          const endpoint = btn.dataset.endpoint || '';
          if (!endpoint) return;
          try {
            const res = await fetch(endpoint, {
              method: 'DELETE',
              headers: { 'Accept': 'application/json', 'X-CSRF-Token': UserSettingsDomUtils.getCsrfToken() },
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.success) {
              UserSettingsDomUtils.showToast(data.message, 'success', scope);
              setTimeout(() => window.location.reload(), 600);
            } else {
              UserSettingsDomUtils.showToast(data.error || data.message, 'error', scope);
            }
          } catch (err) {
            UserSettingsDomUtils.showToast(err.message, 'error', scope);
          }
        });
      }
    };
    bindDelete('btn-remove-avatar');
    bindDelete('btn-remove-cover');
  }

  static initEmailButtons(root, scope) {
    const bindEmailBtn = (btnId, method, needConfirm) => {
      const btn = root.querySelector ? root.querySelector(`#${btnId}`) : document.getElementById(btnId);
      if (btn && btn.dataset.bound !== '1') {
        btn.dataset.bound = '1';
        btn.addEventListener('click', async (e) => {
          e.preventDefault();
          if (needConfirm) {
            const res = await UserSettingsDomUtils.showModal({
              icon: 'question',
              title: btn.dataset.confirm || '',
              showCancelButton: true,
              confirmButtonText: btn.dataset.swalConfirmYes || '',
              cancelButtonText: btn.dataset.swalConfirmNo || '',
            });
            if (!res.isConfirmed) return;
          }
          const endpoint = btn.dataset.endpoint || (btnId.includes('resend') ? window.__appConfig?.api?.emailChangeResend : window.__appConfig?.api?.emailChangeCancel) || '';
          if (!endpoint) return;
          try {
            const res = await fetch(endpoint, { method, headers: { 'Accept': 'application/json', 'X-CSRF-Token': UserSettingsDomUtils.getCsrfToken() } });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.success) {
              UserSettingsDomUtils.showToast(data.message, 'success', scope);
              if (needConfirm) setTimeout(() => window.location.reload(), 600);
            } else {
              UserSettingsDomUtils.showToast(data.error || data.message, 'error', scope);
            }
          } catch (err) {
            UserSettingsDomUtils.showToast(err.message, 'error', scope);
          }
        });
      }
    };
    bindEmailBtn('btn-resend-email-change', 'POST', false);
    bindEmailBtn('btn-cancel-email-change', 'POST', true);
  }

  static initFriendActions(root, scope) {
    const bindFriendAction = (selector, defaultPathSegment, isRemove = false) => {
      root.querySelectorAll(selector).forEach((btn) => {
        if (btn.dataset.bound === '1') return;
        btn.dataset.bound = '1';
        btn.addEventListener('click', async (e) => {
          e.preventDefault();
          const userId = btn.dataset.userId;
          if (isRemove) {
            const res = await UserSettingsDomUtils.showModal({
              icon: 'warning',
              title: btn.dataset.confirm || '',
              showCancelButton: true,
              confirmButtonText: btn.dataset.swalConfirmYes || '',
              cancelButtonText: btn.dataset.swalConfirmNo || '',
            });
            if (!res.isConfirmed) return;
          }
          const endpoint = btn.dataset.endpoint || (userId && window.__appConfig?.api?.socialFriends ? `${window.__appConfig.api.socialFriends}/${userId}/${defaultPathSegment}` : '');
          if (!endpoint) return;
          try {
            const res = await fetch(endpoint, {
              method: 'POST',
              headers: { 'Accept': 'application/json', 'X-CSRF-Token': UserSettingsDomUtils.getCsrfToken() },
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.success) {
              UserSettingsDomUtils.showToast(data.message, 'success', scope);
              if (isRemove) {
                document.getElementById(`friend-item-${userId}`)?.remove();
                const badge = document.getElementById('friends-count-badge');
                if (badge) badge.textContent = String(Math.max(0, parseInt(badge.textContent || '0', 10) - 1));
                if (document.querySelectorAll('#friends-list-container .profile-item-card').length === 0) {
                  document.getElementById('friends-empty-state')?.classList.remove('hidden');
                }
              } else {
                document.getElementById(`pending-req-${userId}`)?.remove();
                if (document.querySelectorAll('#pending-requests-list .profile-item-card').length === 0) {
                  document.getElementById('pending-friends-section')?.remove();
                }
                const pendingBadge = document.querySelector('[data-pending-friend-count]');
                if (pendingBadge) {
                  const c = parseInt(pendingBadge.textContent || '1', 10) - 1;
                  if (c <= 0) pendingBadge.remove();
                  else pendingBadge.textContent = String(c);
                }
              }
            } else {
              UserSettingsDomUtils.showToast(data.error || data.message, 'error', scope);
            }
          } catch (err) {
            UserSettingsDomUtils.showToast(err.message, 'error', scope);
          }
        });
      });
    };
    bindFriendAction('[data-action="friend-accept"]', 'accept', false);
    bindFriendAction('[data-action="friend-reject"]', 'reject', false);
    bindFriendAction('[data-action="friend-remove"]', 'remove', true);
  }
}
