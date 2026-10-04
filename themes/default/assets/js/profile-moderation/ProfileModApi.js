export class ProfileModApi {
  constructor(csrfToken, i18n) {
    this.csrfToken = csrfToken;
    this.i18n = i18n;
  }

  showNotification(msg, type = 'success') {
    if (typeof window.Swal !== 'undefined' && typeof window.Swal.fire === 'function') {
      window.Swal.fire({
        toast: true,
        position: 'top-end',
        icon: type === 'error' ? 'error' : 'success',
        title: msg,
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        background: 'var(--color-surface, #141722)',
        color: 'var(--color-text, #f1f5f9)',
      });
      return;
    }
    if (typeof window.ManuxToast !== 'undefined' && typeof window.ManuxToast.show === 'function') {
      window.ManuxToast.show(msg, type);
    }
  }

  async confirmDialog(title) {
    if (typeof window.Swal !== 'undefined' && typeof window.Swal.fire === 'function') {
      const res = await window.Swal.fire({
        title: title,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: this.i18n.confirmYes,
        cancelButtonText: this.i18n.cancel,
        background: 'var(--color-surface, #141722)',
        color: 'var(--color-text, #f1f5f9)',
      });
      return Boolean(res.isConfirmed);
    }
    return true;
  }

  async fetch(url, method, body = null) {
    const headers = { 'Accept': 'application/json', 'Content-Type': 'application/json' };
    if (this.csrfToken) headers['X-CSRF-Token'] = this.csrfToken;
    const opts = { method, headers, credentials: 'same-origin' };
    if (body) opts.body = JSON.stringify(body);
    const res = await window.fetch(url, opts);
    const json = await res.json();
    if (!res.ok) throw new Error(json.message || json.error || this.i18n.error);
    return json;
  }
}
