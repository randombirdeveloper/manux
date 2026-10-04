import { showFieldError, showFormError } from './BlogCommentErrors.js';
import { validateCommentForm } from './BlogCommentValidator.js';

export async function handleCommentSubmit(e, cform, submitBtn) {
  e.preventDefault();

  if (!validateCommentForm(cform)) {
    return;
  }

  if (cform.dataset.submitting === '1') {
    return;
  }

  cform.dataset.submitting = '1';
  if (submitBtn) {
    submitBtn.disabled = true;
    submitBtn.classList.add('is-loading');
  }

  const actionUrl = cform.getAttribute('action');
  const formData = new FormData(cform);

  try {
    const res = await fetch(actionUrl, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
      body: formData,
    });
    const data = await res.json();

    if (res.ok && data.success) {
      if (window.Swal) {
        await window.Swal.fire({
          icon: 'success',
          text: data.message || '',
          toast: true,
          position: 'top-end',
          timer: 2000,
          showConfirmButton: false,
        });
      }
      window.location.reload();
    } else {
      delete cform.dataset.submitting;
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.classList.remove('is-loading');
      }

      if (data.errors && typeof data.errors === 'object') {
        let firstErrField = null;
        Object.entries(data.errors).forEach(([fname, err]) => {
          const msg = Array.isArray(err) ? (err[0] || '') : String(err);
          showFieldError(cform, fname, msg);
          if (!firstErrField) {
            firstErrField = cform.querySelector(`[name="${fname}"]`);
          }
        });
        if (firstErrField) {
          firstErrField.focus();
        }
      } else if (data.error || data.message) {
        showFormError(cform, data.error || data.message);
        if (window.Swal) {
          window.Swal.fire({
            icon: 'error',
            text: data.error || data.message || '',
            toast: true,
            position: 'top-end',
            timer: 3500,
            showConfirmButton: false,
          });
        }
      }
    }
  } catch (err) {
    delete cform.dataset.submitting;
    if (submitBtn) {
      submitBtn.disabled = false;
      submitBtn.classList.remove('is-loading');
    }
    if (window.Swal) {
      window.Swal.fire({
        icon: 'error',
        text: err?.message || '',
        toast: true,
        position: 'top-end',
        timer: 3500,
        showConfirmButton: false,
      });
    }
  }
}
