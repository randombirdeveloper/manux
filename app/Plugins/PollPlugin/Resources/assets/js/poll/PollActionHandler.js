import { PollDomUtils } from './PollDomUtils.js';

export class PollActionHandler {
  static async handleClose(threadId, btn) {
    const conf = await PollDomUtils.showAlert({
      title: btn.getAttribute('data-swal-title') || '',
      text: btn.getAttribute('data-swal-text') || '',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: btn.getAttribute('data-swal-confirm-btn') || '',
      cancelButtonText: btn.getAttribute('data-swal-cancel-btn') || '',
    });
    if (!conf.isConfirmed) return;

    const token = PollDomUtils.getCsrfToken();
    const closeUrl = btn.getAttribute('data-close-url') || window.__appConfig?.api?.pollCloseTemplate?.replace(':id', String(threadId)) || '';
    if (!closeUrl) return;
    const res = await fetch(closeUrl, {
      method: 'POST',
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': token,
        'X-Requested-With': 'XMLHttpRequest',
      },
    });
    if (res.ok) {
      window.location.reload();
    } else {
      const err = await res.json().catch(() => ({}));
      PollDomUtils.showAlert({ icon: 'error', text: err.error || '' });
    }
  }

  static async handleReopen(threadId, btn) {
    const conf = await PollDomUtils.showAlert({
      title: btn.getAttribute('data-swal-title') || '',
      html: '<input type="datetime-local" id="swalReopenExpires" class="swal2-input">',
      showCancelButton: true,
      confirmButtonText: btn.getAttribute('data-swal-confirm-btn') || '',
      preConfirm: () => {
        const el = document.getElementById('swalReopenExpires');
        return el ? el.value : null;
      },
    });
    if (!conf.isConfirmed) return;

    const token = PollDomUtils.getCsrfToken();
    const reopenUrl = btn.getAttribute('data-reopen-url') || window.__appConfig?.api?.pollReopenTemplate?.replace(':id', String(threadId)) || '';
    if (!reopenUrl) return;
    const res = await fetch(reopenUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': token,
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({ expires_at: conf.value }),
    });
    if (res.ok) {
      window.location.reload();
    } else {
      const err = await res.json().catch(() => ({}));
      PollDomUtils.showAlert({ icon: 'error', text: err.error || '' });
    }
  }

  static async handleDelete(threadId, btn) {
    const conf = await PollDomUtils.showAlert({
      title: btn.getAttribute('data-swal-title') || '',
      text: btn.getAttribute('data-swal-text') || '',
      icon: 'error',
      showCancelButton: true,
      confirmButtonColor: '#e11d48',
      confirmButtonText: btn.getAttribute('data-swal-confirm-btn') || '',
      cancelButtonText: btn.getAttribute('data-swal-cancel-btn') || '',
    });
    if (!conf.isConfirmed) return;

    const token = PollDomUtils.getCsrfToken();
    const deleteUrl = btn.getAttribute('data-delete-url') || window.__appConfig?.api?.pollDeleteTemplate?.replace(':id', String(threadId)) || '';
    if (!deleteUrl) return;
    const res = await fetch(deleteUrl, {
      method: 'DELETE',
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': token,
        'X-Requested-With': 'XMLHttpRequest',
      },
    });
    if (res.ok) {
      window.location.reload();
    } else {
      const err = await res.json().catch(() => ({}));
      PollDomUtils.showAlert({ icon: 'error', text: err.error || '' });
    }
  }
}
