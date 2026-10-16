export const bindFormValidation = (root = document) => {
  const forms = root.querySelectorAll('form:not([novalidate])');
  forms.forEach(form => {
    if (form.dataset.validationBound || form.classList.contains('search-card__form') || form.hasAttribute('data-no-inline-error')) return;
    form.dataset.validationBound = 'true';

    const inputs = form.querySelectorAll('input, textarea, select');

    const getErrorContainer = (field) => {
      const wrapper = field.closest('.input-icon-wrapper, .form-input-wrapper, .auth-field__control, .custom-select-container') || field;
      return { wrapper, container: wrapper.parentNode || field.parentNode };
    };

    const showInlineError = (field, message) => {
      const { wrapper, container } = getErrorContainer(field);
      if (!container) return;
      let errorEl = container.querySelector(':scope > .form-inline-error') || container.querySelector('.form-inline-error');
      if (!errorEl) {
        errorEl = document.createElement('div');
        errorEl.className = 'card status-card status-card--danger badge--danger status-card--compact status-card--minimal form-inline-error mt-2';
        errorEl.setAttribute('role', 'alert');
        if (wrapper && typeof wrapper.insertAdjacentElement === 'function') {
          wrapper.insertAdjacentElement('afterend', errorEl);
        } else {
          container.appendChild(errorEl);
        }
      }
      errorEl.innerHTML = '<div class="status-card__icon-wrap" aria-hidden="true"><i class="fa-solid fa-circle-exclamation"></i></div><div class="status-card__content"><div class="status-card__message"></div></div>';
      const msgNode = errorEl.querySelector('.status-card__message');
      if (msgNode) {
        msgNode.textContent = message;
      }
      field.classList.add('border-rose-500');
      field.setAttribute('aria-invalid', 'true');
    };

    const clearInlineError = (field) => {
      const { container } = getErrorContainer(field);
      const errorEl = container ? (container.querySelector(':scope > .form-inline-error') || container.querySelector('.form-inline-error')) : null;
      if (errorEl) {
        errorEl.remove();
      }
      field.classList.remove('border-rose-500');
      field.removeAttribute('aria-invalid');
    };

    const validateField = (field) => {
      if (field.disabled || field.type === 'hidden' || field.type === 'submit' || field.type === 'button') return true;
      if (!field.checkValidity()) {
        const message = field.validationMessage || form.dataset.errorRequired || '';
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
        const { container } = getErrorContainer(input);
        if (container && container.querySelector('.form-inline-error')) {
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
};

export const setupSearchCards = (root = document) => {
  root.querySelectorAll('.search-card__form, .search-form, .content-missing-search-form, .notfound-search-form').forEach(form => {
    if (form.dataset.searchBound) return;
    form.dataset.searchBound = 'true';
    const input = form.querySelector('.search-card__input, .search-form__input, .content-missing-search-input, .notfound-search-input, input[type="search"]');
    const clearBtn = form.querySelector('.search-card__clear-btn, .search-form__clear');
    const feedbackEl = form.parentElement?.querySelector('#content-missing-search-feedback, #notfound-search-feedback, .content-missing-search-feedback, .notfound-search-feedback') ||
      document.getElementById('content-missing-search-feedback') ||
      document.getElementById('notfound-search-feedback');

    if (!input) return;

    const clearError = () => {
      input.removeAttribute('aria-invalid');
      input.classList.remove('search-card__input--invalid');
      if (feedbackEl) {
        feedbackEl.classList.add('hidden');
      }
    };

    const updateClear = () => {
      if (clearBtn) {
        clearBtn.hidden = input.value.length === 0;
      }
    };

    updateClear();

    input.addEventListener('input', () => {
      clearError();
      updateClear();
    });

    if (clearBtn) {
      clearBtn.addEventListener('click', () => {
        input.value = '';
        clearError();
        updateClear();
        input.focus();
      });
    }

    const validate = (e) => {
      const val = input.value.trim();
      if (val === '') {
        if (e) {
          e.preventDefault();
          e.stopPropagation();
          if (typeof e.stopImmediatePropagation === 'function') {
            e.stopImmediatePropagation();
          }
        }
        input.setAttribute('aria-invalid', 'true');
        input.classList.add('search-card__input--invalid');
        if (feedbackEl) {
          feedbackEl.classList.remove('hidden');
        }
        input.focus();
        const emptyMsg = form.dataset.errorEmpty || document.querySelector('[data-swal-config]')?.dataset?.searchEmpty || '';
        if (emptyMsg && typeof Swal !== 'undefined' && !feedbackEl) {
          Swal.fire({
            icon: 'warning',
            text: emptyMsg,
            timer: 2500,
            showConfirmButton: false,
            toast: true,
            position: 'top-end'
          });
        }
        return false;
      }
      return true;
    };

    const searchBtn = form.querySelector('.search-card__btn, .content-missing-search-btn, .notfound-search-btn, button[type="submit"]');
    if (searchBtn) {
      searchBtn.addEventListener('click', (e) => {
        if (!validate(e)) {
          e.preventDefault();
          e.stopPropagation();
          if (typeof e.stopImmediatePropagation === 'function') {
            e.stopImmediatePropagation();
          }
        }
      });
    }

    form.addEventListener('submit', (e) => {
      if (!validate(e)) {
        e.preventDefault();
        e.stopPropagation();
        if (typeof e.stopImmediatePropagation === 'function') {
          e.stopImmediatePropagation();
        }
      }
    }, true);
  });
};

export const applyStoredStates = (root = document) => {
  setupSearchCards(root);
  root.querySelectorAll('[data-collapse-target]:not([data-overview-collapse])').forEach(btn => {
    const storageKey = btn.getAttribute('data-collapse-storage');
    let isCollapsed = false;
    if (storageKey) {
      try {
        isCollapsed = localStorage.getItem(storageKey) === 'collapsed';
      } catch (e) {
        isCollapsed = false;
      }
    }
    if (!isCollapsed) return;
    const targetSelector = btn.getAttribute('data-collapse-target');
    const target = document.querySelector(targetSelector);
    if (!target) return;
    target.hidden = true;
    target.classList.add('hidden');
    btn.setAttribute('aria-expanded', 'false');
    const expandLabel = btn.getAttribute('data-collapse-expand-label');
    if (expandLabel) {
      btn.setAttribute('aria-label', expandLabel);
    }
    const icon = btn.querySelector('.fa-chevron-up, .fa-chevron-down, .panel__collapse-icon');
    if (icon) {
      icon.classList.add('rotate-180');
    }
    const card = btn.closest('.forum-card, .panel, .category-group');
    if (card) {
      card.classList.add('panel--collapsed');
      card.classList.add('category-group--collapsed');
    }
  });

  root.querySelectorAll('.sidebar-widget[data-widget-id]').forEach((widget) => {
    const widgetId = widget.getAttribute('data-widget-id');
    if (!widgetId) return;
    try {
      if (typeof localStorage !== 'undefined' && localStorage.getItem('sidebar_widget_' + widgetId) === 'collapsed') {
        widget.classList.add('is-collapsed');
        widget.classList.add('sidebar-widget--collapsed');
        const toggleBtn = widget.querySelector('.sidebar-widget__toggle');
        if (toggleBtn) {
          toggleBtn.setAttribute('aria-expanded', 'false');
        }
      }
    } catch (e) {}
  });

  try {
    if (typeof localStorage !== 'undefined') {
      const savedMode = localStorage.getItem('category_view_mode') || 'double';
      root.querySelectorAll('.view-mode-switcher').forEach((switcher) => {
        const isSingle = savedMode === 'single' || savedMode === 'list';
        const targetBtn = isSingle
          ? (switcher.querySelector('[data-category-view="single"]') || switcher.querySelector('[data-category-view="list"]'))
          : (switcher.querySelector('[data-category-view="double"]') || switcher.querySelector('[data-category-view="grid"]'));
        if (targetBtn && !targetBtn.classList.contains('view-mode-btn--active')) {
          targetBtn.click();
        }
      });
    }
  } catch (err) {
    console.warn(err);
  }

  try {
    if (typeof localStorage !== 'undefined') {
      const savedThreadsMode = localStorage.getItem('threads_view_mode') || 'single';
      root.querySelectorAll('.threads-view-mode-switcher').forEach((switcher) => {
        const activeBtn = switcher.querySelector('[data-threads-view="' + savedThreadsMode + '"]');
        if (activeBtn) {
          switcher.querySelectorAll('[data-threads-view]').forEach((b) => {
            const isActive = b === activeBtn;
            b.classList.toggle('view-mode-btn--active', isActive);
            b.setAttribute('aria-pressed', isActive ? 'true' : 'false');
          });
        }
      });
      root.querySelectorAll('[data-threads-list]').forEach((list) => {
        list.classList.toggle('threads-panel--double', savedThreadsMode === 'double');
        list.classList.toggle('threads-panel--single', savedThreadsMode !== 'double');
      });
    }
  } catch (err) {
    console.warn(err);
  }

  if (document.querySelector('#page-builder-root')) {
    import('../builder/page-builder.js').then(({ PageBuilderApp }) => {
      window.builderApp = new PageBuilderApp();
    });
  }

  const designerToggle = document.querySelector('#live-designer-toggle');
  if (designerToggle) {
    const loadDesignerStyles = () => {
      if (!document.querySelector('link[data-live-designer-style]')) {
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.setAttribute('data-live-designer-style', 'true');
        const panel = document.querySelector('#live-designer-panel');
        link.href = panel?.dataset?.styleUrl || '/themes/default/assets/css/live-designer.css';
        document.head.appendChild(link);
      }
    };

    const startDesigner = async () => {
      loadDesignerStyles();
      if (!window.liveDesignerApp) {
        const { LiveDesignerApp } = await import('../builder/live-designer.js');
        window.liveDesignerApp = new LiveDesignerApp();
      }
      if (window.liveDesignerApp && !window.liveDesignerApp.isOpen) {
        await window.liveDesignerApp.open();
      }
    };

    const isPreview = new URLSearchParams(window.location.search).has('live_preview') ||
      document.body.classList.contains('live-designer-open');
    if (isPreview) {
      startDesigner();
    } else {
      designerToggle.addEventListener('click', () => {
        startDesigner();
      }, { once: true });
    }
  }

  if (document.querySelector('#leaderboard-app') && typeof window.initLeaderboard === 'function') {
    window.initLeaderboard();
  }
};
