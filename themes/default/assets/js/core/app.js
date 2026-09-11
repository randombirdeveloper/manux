import { initOverview } from './overview.js';
import { initTopicActions } from '../topic-actions.js';

if (typeof window !== 'undefined' && window.htmx) {
  window.htmx.config.defaultSwapStyle = 'innerHTML';
  window.htmx.config.allowScriptTags = true;
  window.htmx.config.includeIndicatorStyles = false;
}

const setupProgressBar = () => {
  let timer = null;

  const getBar = () => document.getElementById('spa-progress-bar');

  const resetBar = (bar) => {
    bar.classList.remove('is-active', 'is-loading', 'is-swapping', 'is-finished', 'is-error');
  };

  document.addEventListener('htmx:beforeRequest', () => {
    const bar = getBar();
    if (!bar) return;
    clearTimeout(timer);
    resetBar(bar);
    bar.classList.add('is-active');
    timer = setTimeout(() => {
      if (bar.classList.contains('is-active') && !bar.classList.contains('is-finished')) {
        bar.classList.add('is-loading');
      }
    }, 200);
  });

  document.addEventListener('htmx:beforeSwap', () => {
    const bar = getBar();
    if (!bar) return;
    clearTimeout(timer);
    bar.classList.add('is-swapping');
  });

  document.addEventListener('htmx:afterSwap', () => {
    const bar = getBar();
    if (!bar) return;
    clearTimeout(timer);
    bar.classList.add('is-finished');
    timer = setTimeout(() => {
      resetBar(bar);
    }, 300);
  });

  document.addEventListener('htmx:responseError', () => {
    const bar = getBar();
    if (!bar) return;
    clearTimeout(timer);
    bar.classList.remove('is-active', 'is-loading', 'is-swapping');
    bar.classList.add('is-error');
    timer = setTimeout(() => {
      resetBar(bar);
    }, 600);
  });

  document.addEventListener('htmx:sendError', () => {
    const bar = getBar();
    if (!bar) return;
    clearTimeout(timer);
    bar.classList.remove('is-active', 'is-loading', 'is-swapping');
    bar.classList.add('is-error');
    timer = setTimeout(() => {
      resetBar(bar);
    }, 600);
  });
};

document.addEventListener('htmx:configRequest', (event) => {
  const token = document.querySelector('meta[name="csrf-token"]');
  if (token && event.detail && event.detail.headers) {
    event.detail.headers['X-CSRF-Token'] = token.content;
  }
});

const bindFormValidation = (root = document) => {
  const forms = root.querySelectorAll('form:not([novalidate])');
  forms.forEach(form => {
    if (form.dataset.validationBound || form.classList.contains('search-card__form') || form.hasAttribute('data-no-inline-error')) return;
    form.dataset.validationBound = 'true';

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
};

const setupSearchCards = (root = document) => {
  root.querySelectorAll('.search-card__form').forEach(form => {
    if (form.dataset.searchBound) return;
    form.dataset.searchBound = 'true';
    const input = form.querySelector('.search-card__input');
    const clearBtn = form.querySelector('.search-card__clear-btn');
    if (!input) return;

    const clearError = () => {
      input.removeAttribute('aria-invalid');
      input.classList.remove('search-card__input--invalid');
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

    form.addEventListener('submit', (e) => {
      const val = input.value.trim();
      if (val === '') {
        e.preventDefault();
        input.setAttribute('aria-invalid', 'true');
        input.classList.add('search-card__input--invalid');
        input.focus();
        const emptyMsg = form.dataset.errorEmpty || 'Lütfen bir arama terimi girin.';
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'warning',
            text: emptyMsg,
            timer: 2500,
            showConfirmButton: false,
            toast: true,
            position: 'top-end'
          });
        }
      }
    });
  });
};

const applyStoredStates = (root = document) => {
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
    const card = btn.closest('.forum-card, .panel');
    if (card) {
      card.classList.add('panel--collapsed');
    }
  });

  try {
    const savedMode = localStorage.getItem('category_view_mode');
    if (savedMode) {
      root.querySelectorAll('.view-mode-switcher').forEach((switcher) => {
        const activeBtn = switcher.querySelector('[data-category-view="' + savedMode + '"]');
        if (activeBtn && !activeBtn.classList.contains('view-mode-btn--active')) {
          activeBtn.click();
        }
      });
    }
  } catch (err) {
    console.warn(err);
  }

  try {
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
  } catch (err) {
    console.warn(err);
  }

  if (document.querySelector('#page-builder-root')) {
    import('../builder/page-builder.js').then(({ PageBuilderApp }) => {
      window.builderApp = new PageBuilderApp();
    });
  }

  if (document.querySelector('#leaderboard-app') && typeof window.initLeaderboard === 'function') {
    window.initLeaderboard();
  }
};

const initApp = () => {
  setupProgressBar();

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
    document.documentElement.dataset.themeMode = mode;
    document.documentElement.classList.toggle('light', resolvedMode === 'light');
    document.documentElement.classList.toggle('dark', resolvedMode !== 'light');
    try {
      localStorage.setItem('theme_mode', mode);
      localStorage.removeItem('theme');
    } catch (err) {
      console.warn(err);
    }
    window.dispatchEvent(new CustomEvent('theme-mode-changed', { detail: { mode: resolvedMode, rawMode: mode } }));
  };

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('#theme-toggle, #mobile-theme-toggle, [data-theme-toggle]');
    if (!btn) return;
    const current = document.documentElement.getAttribute('data-theme') || (document.documentElement.classList.contains('light') ? 'light' : 'dark');
    const next = current === 'light' ? 'dark' : 'light';
    applyTheme(next);
  });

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

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-collapse-target]:not([data-overview-collapse])');
    if (!btn) return;
    const targetSelector = btn.getAttribute('data-collapse-target');
    const storageKey = btn.getAttribute('data-collapse-storage');
    const target = document.querySelector(targetSelector);
    if (!target) return;

    const isHidden = target.classList.toggle('hidden');
    target.hidden = isHidden;
    btn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
    const expandLabel = btn.getAttribute('data-collapse-expand-label');
    const collapseLabel = btn.getAttribute('data-collapse-collapse-label');
    if (expandLabel && collapseLabel) {
      btn.setAttribute('aria-label', isHidden ? expandLabel : collapseLabel);
    }
    const icon = btn.querySelector('.fa-chevron-up, .fa-chevron-down, .panel__collapse-icon');
    if (icon) {
      icon.classList.toggle('rotate-180', isHidden);
    }
    const card = btn.closest('.forum-card, .panel');
    if (card) {
      card.classList.toggle('panel--collapsed', isHidden);
    }
    if (storageKey) {
      try {
        localStorage.setItem(storageKey, isHidden ? 'collapsed' : 'expanded');
      } catch (err) {}
    }
  });

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-category-view]');
    if (!btn) return;
    const mode = btn.dataset.categoryView;
    const targetSelector = btn.dataset.target;
    const target = targetSelector ? document.querySelector(targetSelector) : btn.closest('.category-section')?.querySelector('.category-grid');
    if (!target) return;

    const switcher = btn.closest('.view-mode-switcher');
    if (switcher) {
      switcher.querySelectorAll('[data-category-view]').forEach((b) => {
        const isActive = b === btn;
        b.classList.toggle('view-mode-btn--active', isActive);
        b.setAttribute('aria-pressed', isActive ? 'true' : 'false');
      });
    }

    if (mode === 'list') {
      target.classList.remove('category-grid--cols-2', 'category-grid--cols-3');
      target.classList.add('category-grid--cols-1', 'category-grid--list');
    } else {
      target.classList.remove('category-grid--cols-1', 'category-grid--list', 'category-grid--cols-3');
      target.classList.add('category-grid--cols-2');
    }

    try {
      localStorage.setItem('category_view_mode', mode);
    } catch (err) {
      console.warn(err);
    }
  });

  document.addEventListener('click', (e) => {
    const backBtn = e.target.closest('#back-to-top');
    if (backBtn) {
      window.scrollTo({ top: 0, behavior: 'smooth' });
      return;
    }

    const annBtn = e.target.closest('[data-announcement-toggle]');
    if (annBtn) {
      const panel = annBtn.closest('.community-widget') || annBtn.parentElement;
      const text = panel ? panel.querySelector('.community-widget__text') : null;
      if (text) {
        const isExpanded = annBtn.getAttribute('aria-expanded') === 'true';
        annBtn.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
        text.classList.toggle('community-widget__text--expanded', !isExpanded);
        const labelSpan = annBtn.querySelector('span');
        if (labelSpan) {
          labelSpan.textContent = isExpanded
            ? (annBtn.getAttribute('data-text-more') || labelSpan.textContent)
            : (annBtn.getAttribute('data-text-less') || labelSpan.textContent);
        }
      }
      return;
    }

    const memBtn = e.target.closest('[data-members-toggle]');
    if (memBtn) {
      const panel = memBtn.closest('.community-widget') || memBtn.parentElement;
      const list = panel ? panel.querySelector('[data-community-members]') : null;
      if (list) {
        const isExpanded = memBtn.getAttribute('aria-expanded') === 'true';
        memBtn.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
        list.classList.toggle('community-members--expanded', !isExpanded);
        const labelSpan = memBtn.querySelector('span');
        if (labelSpan) {
          labelSpan.textContent = isExpanded
            ? (memBtn.getAttribute('data-text-more') || labelSpan.textContent)
            : (memBtn.getAttribute('data-text-less') || labelSpan.textContent);
        }
      }
      return;
    }

    const threadsViewBtn = e.target.closest('[data-threads-view]');
    if (threadsViewBtn) {
      const mode = threadsViewBtn.getAttribute('data-threads-view') || 'single';
      const switcher = threadsViewBtn.closest('.threads-view-mode-switcher');
      if (switcher) {
        switcher.querySelectorAll('[data-threads-view]').forEach((b) => {
          const isActive = b === threadsViewBtn;
          b.classList.toggle('view-mode-btn--active', isActive);
          b.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });
      }
      const section = threadsViewBtn.closest('.discussion-index-section') || document;
      section.querySelectorAll('[data-threads-list]').forEach((list) => {
        list.classList.toggle('threads-panel--double', mode === 'double');
        list.classList.toggle('threads-panel--single', mode !== 'double');
      });
      try {
        localStorage.setItem('threads_view_mode', mode);
      } catch (err) {
        console.warn(err);
      }
      return;
    }

    const filterToggleBtn = e.target.closest('[data-threads-filter-toggle]');
    if (filterToggleBtn) {
      const toolbar = filterToggleBtn.closest('.threads-toolbar');
      const filters = toolbar ? toolbar.querySelector('[data-threads-filters]') : null;
      if (filters) {
        const isExpanded = filterToggleBtn.getAttribute('aria-expanded') === 'true';
        filterToggleBtn.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
        filters.classList.toggle('threads-toolbar__filters--expanded', !isExpanded);
      }
      return;
    }
  });

  document.addEventListener('submit', async (e) => {
    const newsletterForm = e.target.closest('#footer-newsletter-form');
    if (!newsletterForm) return;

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

  document.addEventListener('submit', async (e) => {
    const themePrefForm = e.target.closest('#theme-preferences-form');
    if (!themePrefForm) return;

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

  document.addEventListener('click', (e) => {
    const tabLink = e.target.closest('.tab-link');
    if (!tabLink) return;
    const targetId = tabLink.dataset.target || tabLink.getAttribute('href');
    if (!targetId || !targetId.startsWith('#')) return;
    const targetPane = document.querySelector(targetId);
    if (!targetPane) return;
    e.preventDefault();

    const tabsContainer = tabLink.closest('.tabs');
    if (tabsContainer) {
      tabsContainer.querySelectorAll('.tab-link').forEach((tl) => {
        tl.classList.remove('tab-link--active');
        tl.setAttribute('aria-selected', 'false');
      });
      tabsContainer.querySelectorAll('.tab-pane').forEach((tp) => {
        tp.classList.remove('active');
      });
    }

    tabLink.classList.add('tab-link--active');
    tabLink.setAttribute('aria-selected', 'true');
    targetPane.classList.add('active');
  });

  initOverview();
  initTopicActions();
  applyStoredStates();
  bindFormValidation();

  document.addEventListener('htmx:afterSwap', (event) => {
    const target = event.target instanceof Element ? event.target : document;
    initOverview(target);
    applyStoredStates(target);
    bindFormValidation(target);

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
      }
    }

    window.scrollTo({ top: 0, behavior: 'instant' });
  });
};

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initApp);
} else {
  initApp();
}
