export class FriendActions {
  constructor(showToast, getSwal) {
    this.showToast = showToast;
    this.getSwal = getSwal;
  }

  setup(root) {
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
            this.showToast(data.message || '', 'success');
          } else {
            this.showToast(data.error || data.message || '', 'error');
            btn.disabled = false;
          }
        } catch (err) {
          this.showToast(btn.dataset.errorText || '', 'error');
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
            this.showToast(data.message || '', 'success');
          } else {
            this.showToast(data.error || data.message || '', 'error');
            btn.disabled = false;
          }
        } catch (err) {
          this.showToast(btn.dataset.errorText || '', 'error');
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
            this.showToast(data.message || '', 'info');
          } else {
            this.showToast(data.error || data.message || '', 'error');
            btn.disabled = false;
          }
        } catch (err) {
          this.showToast(btn.dataset.errorText || '', 'error');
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
        const swal = typeof this.getSwal === 'function' ? this.getSwal() : (window.getSwalDark ? window.getSwalDark() : window.Swal);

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
          if (!result.isConfirmed) return;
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
            this.showToast(data.message || '', 'success');
            setTimeout(() => window.location.reload(), 800);
          } else {
            this.showToast(data.error || data.message || '', 'error');
            btn.disabled = false;
          }
        } catch (err) {
          this.showToast(btn.dataset.errorText || '', 'error');
          btn.disabled = false;
        }
      });
    });
  }
}
