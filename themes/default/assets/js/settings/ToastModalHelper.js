export const getSwal = () => {
  if (typeof window !== 'undefined' && typeof window.getSwalDark === 'function') {
    return window.getSwalDark();
  }
  return typeof window !== 'undefined' && typeof Swal !== 'undefined' ? Swal : null;
};

export const getCsrfToken = () => {
  return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
    || document.querySelector('input[name="csrf_token"]')?.value
    || '';
};

export const getFallbackError = (scope = document) => {
  return (scope.querySelector ? scope : document).querySelector('[data-swal-config]')?.dataset?.swalError
    || document.querySelector('[data-swal-config]')?.dataset?.swalError
    || '';
};

export const getFallbackSuccess = (scope = document) => {
  return (scope.querySelector ? scope : document).querySelector('[data-swal-config]')?.dataset?.swalSuccess
    || document.querySelector('[data-swal-config]')?.dataset?.swalSuccess
    || '';
};

export const showToast = (message, icon = 'success', scope = document) => {
  const finalMsg = message || (icon === 'error' ? getFallbackError(scope) : getFallbackSuccess(scope));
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
      customClass: {
        popup: 'swal2-sleek-toast',
        title: 'swal2-sleek-title',
        timerProgressBar: 'swal2-sleek-progress',
      },
    });
    return;
  }
  if (typeof document !== 'undefined') {
    let container = document.getElementById('app-sleek-toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'app-sleek-toast-container';
      container.className = 'app-sleek-toast-container';
      document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    toast.className = `app-sleek-toast app-sleek-toast--${icon}`;
    const iconClass = icon === 'success' ? 'fa-check' : (icon === 'error' ? 'fa-triangle-exclamation' : 'fa-info');
    const iconDiv = document.createElement('div');
    iconDiv.className = 'app-sleek-toast__icon';
    iconDiv.innerHTML = `<i class="fa-solid ${iconClass}"></i>`;
    const msgDiv = document.createElement('div');
    msgDiv.className = 'app-sleek-toast__msg';
    msgDiv.textContent = finalMsg;
    toast.appendChild(iconDiv);
    toast.appendChild(msgDiv);
    container.appendChild(toast);
    setTimeout(() => {
      toast.classList.add('is-hiding');
      setTimeout(() => toast.remove(), 260);
    }, 3000);
  }
};

export const showModal = (options) => {
  const swal = getSwal();
  if (swal) {
    return swal.fire(options);
  }
  return Promise.resolve({ isConfirmed: true });
};
