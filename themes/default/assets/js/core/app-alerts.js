export const initAppAlerts = () => {
  if (typeof Swal === 'undefined') return;

  const lang = document.querySelector('[data-swal-config]')?.dataset || {};
  const swal = Swal.mixin({
    confirmButtonText: lang.swalOk || '',
    cancelButtonText: lang.swalCancel || '',
    customClass: {
      popup: 'swal2-custom-popup',
      title: 'swal2-custom-title',
      htmlContainer: 'swal2-custom-html',
      confirmButton: 'btn btn--primary btn--sm swal2-custom-confirm',
      cancelButton: 'btn btn--outline btn--sm swal2-custom-cancel'
    },
    buttonsStyling: false
  });

  document.querySelectorAll('[data-swal-type]:not(form):not([data-confirm]):not([data-swal-confirm])').forEach((el) => {
    const type = el.getAttribute('data-swal-type') || 'info';
    const title = el.getAttribute('data-swal-title') || '';
    const text = el.getAttribute('data-swal-text') || el.innerText || '';
    const toast = el.hasAttribute('data-swal-toast');

    swal.fire({
      icon: type,
      title: title,
      text: text,
      toast: toast,
      position: toast ? 'top-end' : 'center',
      showConfirmButton: !toast,
      timer: toast ? 3500 : undefined,
      timerProgressBar: toast
    });
  });

  document.addEventListener('submit', (e) => {
    const form = e.target;
    const submitter = e.submitter || null;
    const confirmMsg = submitter?.getAttribute('data-confirm')
      || submitter?.getAttribute('data-swal-confirm')
      || form.getAttribute('data-confirm')
      || form.getAttribute('data-swal-confirm');
    if (confirmMsg && !form.dataset.swalBypassed) {
      e.preventDefault();
      const confirmTitle = submitter?.getAttribute('data-swal-title') || form.getAttribute('data-swal-title') || lang.swalWarning || '';
      const confirmButtonText = submitter?.getAttribute('data-swal-confirm-btn') || form.getAttribute('data-swal-confirm-btn') || lang.swalConfirmYes || '';
      const cancelButtonText = submitter?.getAttribute('data-swal-cancel-btn') || form.getAttribute('data-swal-cancel-btn') || lang.swalConfirmNo || '';
      const iconType = submitter?.getAttribute('data-swal-type') || form.getAttribute('data-swal-type') || 'warning';

      swal.fire({
        title: confirmTitle,
        text: confirmMsg,
        icon: iconType,
        showCancelButton: true,
        confirmButtonText: confirmButtonText,
        cancelButtonText: cancelButtonText
      }).then((result) => {
        if (result.isConfirmed) {
          form.dataset.swalBypassed = 'true';
          if (submitter && submitter.name) {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = submitter.name;
            hidden.value = submitter.value || '';
            form.appendChild(hidden);
          }
          form.submit();
        }
      });
    }
  });
};
