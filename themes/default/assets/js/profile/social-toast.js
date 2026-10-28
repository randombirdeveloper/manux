const getSwal = () => {
  if (typeof window !== 'undefined' && typeof window.getSwalDark === 'function') {
    return window.getSwalDark();
  }
  return typeof window !== 'undefined' && typeof Swal !== 'undefined' ? Swal : null;
};

const getFallbackError = (scope) => {
  return (scope?.querySelector ? scope : document).querySelector('[data-swal-config]')?.dataset?.swalError || document.querySelector('[data-swal-config]')?.dataset?.swalError || '';
};

export const showSocialToast = (message, icon = 'success', scope = document) => {
  const finalMsg = message || (icon === 'error' ? getFallbackError(scope) : '');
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
    toast.innerHTML = `<div class="app-sleek-toast__icon"><i class="fa-solid ${iconClass}"></i></div><div class="app-sleek-toast__msg"></div>`;
    const msgEl = toast.querySelector('.app-sleek-toast__msg');
    if (msgEl) msgEl.textContent = String(finalMsg);
    container.appendChild(toast);
    setTimeout(() => {
      toast.classList.add('is-hiding');
      setTimeout(() => toast.remove(), 260);
    }, 3000);
  }
};
