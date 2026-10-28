export class UserSettingsDomUtils {
  static getSwal() {
    if (typeof window !== 'undefined' && typeof window.getSwalDark === 'function') {
      return window.getSwalDark();
    }
    return typeof window !== 'undefined' && typeof Swal !== 'undefined' ? Swal : null;
  }

  static getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
      || document.querySelector('input[name="csrf_token"]')?.value
      || '';
  }

  static getFallbackError(scope) {
    return (scope?.querySelector ? scope : document).querySelector('[data-swal-config]')?.dataset?.swalError
      || document.querySelector('[data-swal-config]')?.dataset?.swalError
      || '';
  }

  static getFallbackSuccess(scope) {
    return (scope?.querySelector ? scope : document).querySelector('[data-swal-config]')?.dataset?.swalSuccess
      || document.querySelector('[data-swal-config]')?.dataset?.swalSuccess
      || '';
  }

  static showToast(message, icon = 'success', scope = document) {
    const finalMsg = message || (icon === 'error' ? UserSettingsDomUtils.getFallbackError(scope) : UserSettingsDomUtils.getFallbackSuccess(scope));
    if (!finalMsg) return;
    const swal = UserSettingsDomUtils.getSwal();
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
  }

  static showModal(options) {
    const swal = UserSettingsDomUtils.getSwal();
    if (swal) return swal.fire(options);
    return Promise.resolve({ isConfirmed: true });
  }

  static setupPresetImageLoaders(container) {
    if (!container) return;
    container.querySelectorAll('img').forEach((img) => {
      const handleLoad = () => {
        img.classList.add('preset-img-loaded');
        const parentBtn = img.closest('.avatar-preset-select-btn, .banner-preset-select-btn, .profile-banner-preset-btn');
        if (parentBtn) parentBtn.classList.add('has-loaded');
      };
      if (img.dataset.src && !img.getAttribute('src')) img.src = img.dataset.src;
      if (img.dataset.originalSrc && !img.getAttribute('src')) img.src = img.dataset.originalSrc;
      if (img.complete && img.naturalWidth > 0) {
        handleLoad();
      } else {
        img.addEventListener('load', handleLoad, { once: true });
        img.addEventListener('error', handleLoad, { once: true });
        if (typeof img.decode === 'function' && img.src) img.decode().then(handleLoad).catch(() => {});
      }
    });
  }
}
