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
    document.querySelectorAll('[data-swal-type]').forEach(el => {
      const type = el.getAttribute('data-swal-type') || 'info';
      const title = el.getAttribute('data-swal-title') || '';
      const text = el.getAttribute('data-swal-text') || el.innerText || '';
      const toast = el.hasAttribute('data-swal-toast');

      Swal.fire({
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
  }

  if (document.querySelector('#page-builder-root')) {
    window.builderApp = new PageBuilderApp();
  }
});
