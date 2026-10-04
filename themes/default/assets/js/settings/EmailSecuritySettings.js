import { getCsrfToken, showToast, showModal } from './ToastModalHelper.js';

export const setupEmailChangeButtons = (root, scope) => {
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
          showToast(data.message, 'success', scope);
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
          showToast(data.error || data.message, 'error', scope);
          btnResendEmail.disabled = false;
        }
      } catch (err) {
        showToast(err.message, 'error', scope);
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
