document.addEventListener('DOMContentLoaded', () => {
  const availableAccents = ['crimson', 'emerald', 'indigo', 'amber', 'cyan'];

  const applyThemeAccent = (accent) => {
    const safeAccent = availableAccents.includes(accent) ? accent : 'crimson';
    const currentAccent = availableAccents.find(v => document.documentElement.classList.contains(`accent-${v}`));
    if (currentAccent !== safeAccent) {
      if (currentAccent) {
        document.documentElement.classList.replace(`accent-${currentAccent}`, `accent-${safeAccent}`);
      } else {
        document.documentElement.classList.add(`accent-${safeAccent}`);
      }
    }
    try {
      localStorage.setItem('theme_accent', safeAccent);
    } catch (err) {
      console.warn(err);
    }
  };

  const applyTheme = (mode) => {
    let resolvedMode = mode;
    if (resolvedMode === 'auto' || resolvedMode === 'system') {
      const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
      resolvedMode = prefersDark ? 'dark' : 'light';
    } else {
      resolvedMode = resolvedMode === 'light' ? 'light' : 'dark';
    }
    document.documentElement.setAttribute('data-theme', resolvedMode);
    document.documentElement.classList.toggle('light', resolvedMode === 'light');
    document.documentElement.classList.toggle('dark', resolvedMode !== 'light');
    try {
      localStorage.setItem('theme_mode', mode);
      localStorage.removeItem('theme');
    } catch (err) {
      console.warn(err);
    }
  };

  const themeToggleBtn = document.querySelector('#theme-toggle');
  if (themeToggleBtn) {
    themeToggleBtn.addEventListener('click', () => {
      const current = document.documentElement.getAttribute('data-theme') || (document.documentElement.classList.contains('light') ? 'light' : 'dark');
      const next = current === 'light' ? 'dark' : 'light';
      applyTheme(next);
    });
  }

  if (window.matchMedia) {
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
      const currentMode = localStorage.getItem('theme_mode');
      if (currentMode === 'auto' || currentMode === 'system') {
        applyTheme(currentMode);
      }
    });
  }

  let savedTheme = null;
  let savedAccent = null;
  try {
    const legacyTheme = localStorage.getItem('theme');
    savedTheme = localStorage.getItem('theme_mode');
    savedAccent = localStorage.getItem('theme_accent');
    if (!savedTheme && legacyTheme) {
      savedTheme = legacyTheme;
      localStorage.setItem('theme_mode', legacyTheme);
      localStorage.removeItem('theme');
    }
  } catch (err) {
    console.warn(err);
  }
  if (savedTheme) {
    applyTheme(savedTheme);
  }
  if (savedAccent) {
    applyThemeAccent(savedAccent);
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
    import('../builder/page-builder.js').then(({ PageBuilderApp }) => {
      window.builderApp = new PageBuilderApp();
    });
  }

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-collapse-target]');
    if (!btn) return;
    const targetSelector = btn.getAttribute('data-collapse-target');
    const storageKey = btn.getAttribute('data-collapse-storage');
    const target = document.querySelector(targetSelector);
    if (!target) return;

    const isHidden = target.classList.toggle('hidden');
    btn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
    const icon = btn.querySelector('.fa-chevron-up, .fa-chevron-down');
    if (icon) {
      icon.classList.toggle('rotate-180', isHidden);
    }
    if (storageKey) {
      localStorage.setItem(storageKey, isHidden ? 'collapsed' : 'expanded');
    }
  });

  document.querySelectorAll('[data-collapse-target]').forEach(btn => {
    const storageKey = btn.getAttribute('data-collapse-storage');
    if (!storageKey || localStorage.getItem(storageKey) !== 'collapsed') return;
    const targetSelector = btn.getAttribute('data-collapse-target');
    const target = document.querySelector(targetSelector);
    if (!target) return;
    target.classList.add('hidden');
    btn.setAttribute('aria-expanded', 'false');
    const icon = btn.querySelector('.fa-chevron-up, .fa-chevron-down');
    if (icon) {
      icon.classList.add('rotate-180');
    }
  });

  document.addEventListener('click', (e) => {
    const tabBtn = e.target.closest('.overview-tab-btn');
    if (!tabBtn) return;
    const wrap = tabBtn.closest('.overview-tabs-wrapper');
    if (!wrap) return;

    const activeClasses = ['bg-brand-600/20', 'text-brand-300', 'border-brand-500/40', 'shadow-sm', 'font-semibold'];
    const inactiveClasses = ['bg-dark-surface/40', 'text-dark-muted', 'hover:text-white', 'hover:bg-white/5', 'border-transparent'];

    wrap.querySelectorAll('.overview-tab-btn').forEach(b => {
      b.classList.remove(...activeClasses);
      b.classList.add(...inactiveClasses);
    });
    tabBtn.classList.remove(...inactiveClasses);
    tabBtn.classList.add(...activeClasses);

    wrap.querySelectorAll('.overview-tab-pane').forEach(p => {
      p.classList.add('hidden');
    });

    const targetId = tabBtn.getAttribute('data-tab-target');
    if (targetId) {
      const target = document.getElementById(targetId);
      if (target) {
        target.classList.remove('hidden');
      }
    }
  });

  const backToTopBtn = document.getElementById('back-to-top');
  if (backToTopBtn) {
    backToTopBtn.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  const newsletterForm = document.getElementById('footer-newsletter-form');
  if (newsletterForm) {
    newsletterForm.addEventListener('submit', async (e) => {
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
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      document.querySelectorAll('[data-dropdown].open, .dropdown.open, .modal:not(.hidden)').forEach(el => {
        el.classList.remove('open');
        if (el.classList.contains('modal')) {
          el.classList.add('hidden');
        }
      });
      const mobileNav = document.querySelector('#mobile-menu, [data-mobile-menu]');
      if (mobileNav && !mobileNav.classList.contains('hidden')) {
        mobileNav.classList.add('hidden');
        const toggler = document.querySelector('[data-mobile-toggle]');
        if (toggler) {
          toggler.setAttribute('aria-expanded', 'false');
          toggler.focus();
        }
      }
    }
  });

  const themePrefForm = document.querySelector('#theme-preferences-form');
  if (themePrefForm) {
    themePrefForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const formData = new FormData(themePrefForm);
      const mode = formData.get('mode');
      const postbit = formData.get('postbit_orientation');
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
        if (res.ok) {
          if (mode && typeof mode === 'string') {
            applyTheme(mode);
          }
          if (typeof Swal !== 'undefined') {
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
        }
      } catch (err) {
        console.error(err);
      }
    });
  }

  const forms = document.querySelectorAll('form:not([novalidate])');
  forms.forEach(form => {
    const inputs = form.querySelectorAll('input, textarea, select');

    const showInlineError = (field, message) => {
      let errorEl = field.parentNode.querySelector('.form-inline-error');
      if (!errorEl) {
        errorEl = document.createElement('div');
        errorEl.className = 'form-inline-error text-xs text-rose-500 mt-1 flex items-center gap-1';
        field.parentNode.appendChild(errorEl);
      }
      errorEl.innerHTML = `<i class="fa-solid fa-circle-exclamation text-[10px]"></i><span>${message}</span>`;
      field.classList.add('border-rose-500');
    };

    const clearInlineError = (field) => {
      const errorEl = field.parentNode.querySelector('.form-inline-error');
      if (errorEl) {
        errorEl.remove();
      }
      field.classList.remove('border-rose-500');
    };

    const validateField = (field) => {
      if (field.disabled || field.type === 'hidden' || field.type === 'submit' || field.type === 'button') return true;
      if (!field.checkValidity()) {
        const message = field.validationMessage || 'Lütfen bu alanı doldurun.';
        showInlineError(field, message);
        return false;
      } else {
        clearInlineError(field);
        return true;
      }
    };

    inputs.forEach(input => {
      input.addEventListener('blur', () => {
        if (input.value.trim() !== '' || input.hasAttribute('required')) {
          validateField(input);
        }
      });
      input.addEventListener('input', () => {
        if (input.parentNode.querySelector('.form-inline-error')) {
          validateField(input);
        }
      });
    });

    form.addEventListener('submit', (e) => {
      if (form.getAttribute('data-confirm') && !form.dataset.swalBypassed) {
        return;
      }
      let isValid = true;
      inputs.forEach(input => {
        if (!validateField(input)) {
          isValid = false;
        }
      });
      if (!isValid) {
        e.preventDefault();
        const firstInvalid = form.querySelector('.border-rose-500');
        if (firstInvalid) firstInvalid.focus();
        return;
      }

      const submitBtn = form.querySelector('button[type="submit"]');
      if (submitBtn && !submitBtn.disabled) {
        submitBtn.dataset.originalHtml = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-75', 'cursor-not-allowed');
        submitBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin mr-1.5"></i>' + submitBtn.textContent.trim();
        setTimeout(() => {
          if (submitBtn && submitBtn.dataset.originalHtml) {
            submitBtn.disabled = false;
            submitBtn.classList.remove('opacity-75', 'cursor-not-allowed');
            submitBtn.innerHTML = submitBtn.dataset.originalHtml;
          }
        }, 8000);
      }
    });
  });
});

