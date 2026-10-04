import { getCsrfToken, showToast, showModal } from './ToastModalHelper.js';

export const setupSocialFriendsActions = (root, scope) => {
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
          showToast(data.message, 'success', scope);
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
          showToast(data.error || data.message, 'error', scope);
        }
      } catch (err) {
        showToast(err.message, 'error', scope);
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
          showToast(data.message, 'success', scope);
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
          showToast(data.error || data.message, 'error', scope);
        }
      } catch (err) {
        showToast(err.message, 'error', scope);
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
          showToast(data.message, 'success', scope);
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
          showToast(data.error || data.message, 'error', scope);
        }
      } catch (err) {
        showToast(err.message, 'error', scope);
      }
    });
  });
};
