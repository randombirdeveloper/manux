import { PageBuilderApp } from '../builder/page-builder.js';

document.addEventListener('DOMContentLoaded', () => {
  const themeToggleBtn = document.querySelector('#theme-toggle');
  if (themeToggleBtn) {
    themeToggleBtn.addEventListener('click', () => {
      const current = document.documentElement.getAttribute('data-theme');
      const next = current === 'light' ? 'dark' : 'light';
      document.documentElement.setAttribute('data-theme', next);
      localStorage.setItem('theme', next);
    });
  }

  const savedTheme = localStorage.getItem('theme');
  if (savedTheme) {
    document.documentElement.setAttribute('data-theme', savedTheme);
  }

  if (typeof Swal !== 'undefined') {
    const lang = document.querySelector('[data-swal-config]')?.dataset || {};
    const swal = window.getSwalDark ? window.getSwalDark() : Swal.mixin({
      confirmButtonText: lang.swalOk || '',
      cancelButtonText: lang.swalCancel || '',
      customClass: {
        popup: 'bg-dark-surface border border-dark-border text-white rounded-2xl shadow-2xl backdrop-blur-xl',
        title: 'text-white font-bold text-lg',
        htmlContainer: 'text-dark-muted text-sm mt-1',
        confirmButton: 'px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs shadow-lg shadow-brand-600/30 transition-all mx-1 cursor-pointer border-0 outline-none focus:outline-none focus:ring-0',
        cancelButton: 'px-5 py-2.5 rounded-xl bg-dark-bg hover:bg-dark-hover border border-dark-border text-dark-muted hover:text-white font-semibold text-xs transition-all mx-1 cursor-pointer outline-none focus:outline-none focus:ring-0'
      },
      buttonsStyling: false,
      background: '#0a0b0e',
      color: '#ffffff'
    });

    document.querySelectorAll('[data-swal-type]').forEach(el => {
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
      const confirmMsg = form.getAttribute('data-confirm') || form.getAttribute('data-swal-confirm');
      if (confirmMsg && !form.dataset.swalBypassed) {
        e.preventDefault();
        const confirmTitle = form.getAttribute('data-swal-title') || lang.swalWarning || '';
        const confirmButtonText = form.getAttribute('data-swal-confirm-btn') || lang.swalConfirmYes || '';
        const cancelButtonText = form.getAttribute('data-swal-cancel-btn') || lang.swalConfirmNo || '';
        const iconType = form.getAttribute('data-swal-type') || 'warning';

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
            form.submit();
          }
        });
      }
    });
  }

  if (document.querySelector('#page-builder-root')) {
    window.builderApp = new PageBuilderApp();
  }
});
