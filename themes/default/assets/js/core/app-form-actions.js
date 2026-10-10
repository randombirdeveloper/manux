import { attachIdempotencyListeners } from './idempotency.js';

export const initAppFormActions = () => {
  attachIdempotencyListeners();

  document.addEventListener('submit', async (e) => {
    const newsletterForm = e.target.closest('#footer-newsletter-form');
    if (!newsletterForm) return;

    e.preventDefault();
    const submitBtn = document.getElementById('footer-newsletter-submit');
    const emailInput = document.getElementById('footer-newsletter-email');
    if (!emailInput) return;

    const email = emailInput.value.trim();
    if (!email) return;

    if (submitBtn) {
      submitBtn.disabled = true;
    }

    const defaultSuccess = newsletterForm.getAttribute('data-swal-success') || '';
    const fallbackError = newsletterForm.getAttribute('data-swal-error-fallback') || '';
    const fallbackNetwork = newsletterForm.getAttribute('data-swal-network-fallback') || '';

    try {
      const formData = new FormData(newsletterForm);
      const res = await fetch(newsletterForm.action, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
      });

      const data = await res.json().catch(() => ({}));
      if (res.ok) {
        const successMsg = (data.data && data.data.message) || data.message || defaultSuccess;
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'success',
            title: successMsg,
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3500
          });
        }
        emailInput.value = '';
      } else {
        const errorMsg = data.message || data.error || fallbackError;
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'error',
            title: errorMsg,
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 4000
          });
        }
      }
    } catch (err) {
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'error',
          title: fallbackNetwork,
          toast: true,
          position: 'top-end',
          showConfirmButton: false,
          timer: 4000
        });
      }
      console.error(err);
    } finally {
      if (submitBtn) {
        submitBtn.disabled = false;
      }
    }
  });

  document.addEventListener('submit', async (e) => {
    const themePrefForm = e.target.closest('#theme-preferences-form');
    if (!themePrefForm) return;

    e.preventDefault();
    const formData = new FormData(themePrefForm);
    const mode = formData.get('mode');
    const postbit = formData.get('postbit_orientation');
    if (mode && typeof mode === 'string' && typeof window.applyTheme === 'function') {
      window.applyTheme(mode);
    }
    const payload = {
      theme: 'default',
      preferences: {
        mode: mode,
        postbit_orientation: postbit
      }
    };
    const csrfToken = formData.get('_token') || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    try {
      const res = await fetch(themePrefForm.action, {
        method: 'PUT',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-Token': csrfToken
        },
        body: JSON.stringify(payload)
      });
      if (res.ok && typeof Swal !== 'undefined') {
        const lang = document.querySelector('[data-swal-config]')?.dataset || {};
        Swal.fire({
          icon: 'success',
          title: lang.swalOk || '',
          text: '',
          toast: true,
          position: 'top-end',
          showConfirmButton: false,
          timer: 3000
        });
      }
    } catch (err) {
      console.error(err);
    }
  });
};
