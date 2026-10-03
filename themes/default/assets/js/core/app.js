import { initOverview } from './overview.js';
import { initTopicActions } from '../topic-actions.js';
import '../spotlight-modal.js';
import '../guest-nickname.js';
import { initNotificationDrawer } from '../notification-drawer.js';
import { initNotificationBadgePoller } from '../notification-badge-poller.js';
import { initWebVitals } from './vitals.js';
import { initSearchPage } from '../search.js';
import { initAvatarFallbacks } from '../common/avatar-fallback.js';
import './shell-navigator.js';

if (typeof window !== 'undefined') {
  if (!window.__appConfig) {
    const metaEl = typeof document !== 'undefined' ? document.querySelector('meta[name="app-config"]') : null;
    if (metaEl && metaEl.content) {
      try {
        window.__appConfig = JSON.parse(metaEl.content);
      } catch (e) {}
    }
  }
}

if (typeof window !== 'undefined' && window.htmx) {
  window.htmx.config.defaultSwapStyle = 'innerHTML';
  window.htmx.config.allowScriptTags = false;
  window.htmx.config.includeIndicatorStyles = false;
}

import { setupProgressBar } from './progress-bar.js';
import { bindFormValidation, setupSearchCards, applyStoredStates } from './app-helpers.js';
import { registerPageModule, mountModules, unmountModules } from './page-module-registry.js';
import { initInstantPreload } from '../navigation/instant-preload.js';
import { initBlogHero, unmountBlogHero } from '../blog-hero.js';

registerPageModule('blog-hero', {
  selector: '[data-blog-hero="true"], [data-blog-slider="true"]',
  mount: (root) => initBlogHero(root),
  unmount: (root) => unmountBlogHero(root)
});

export { setupProgressBar, mountModules, unmountModules, initInstantPreload, initBlogHero, unmountBlogHero };

const initApp = () => {
  setupProgressBar();
  initInstantPreload();
  initAvatarFallbacks(document);

  const applyThemeAccent = (accent) => {
    if (window.ThemeManager) {
      window.ThemeManager.apply({ accent });
    }
  };

  const applyTheme = (mode) => {
    if (window.ThemeManager) {
      window.ThemeManager.apply({ mode });
    }
  };

  window.applyTheme = applyTheme;
  window.applyThemeAccent = applyThemeAccent;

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
    const card = e.target.closest('.category-card[data-href], .forum-row[data-href]');
    if (!card) return;
    if (document.body.classList.contains('live-designer-open')) return;

    const interactive = e.target.closest('a, button, input, select, textarea, [role="button"]');
    if (interactive && interactive !== card) {
      return;
    }

    const href = card.dataset.href;
    if (!href) return;

    if (e.ctrlKey || e.metaKey || e.button === 1) {
      window.open(href, '_blank');
      return;
    }

    const innerLink = card.querySelector('a');
    if (innerLink && innerLink !== e.target) {
      innerLink.click();
      return;
    }

    if (window.htmx && typeof window.htmx.ajax === 'function') {
      window.htmx.ajax('GET', href, { target: 'body', swap: 'innerHTML', pushUrl: true });
    } else {
      window.location.href = href;
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Enter' && e.key !== ' ') return;
    const active = document.activeElement;
    if (!active || !active.matches('.category-card[data-href], .forum-row[data-href]')) return;
    if (active.querySelector('a:focus, button:focus')) return;

    const href = active.dataset.href;
    if (!href) return;

    e.preventDefault();
    if (e.ctrlKey || e.metaKey) {
      window.open(href, '_blank');
      return;
    }

    const innerLink = active.querySelector('a');
    if (innerLink) {
      innerLink.click();
      return;
    }

    if (window.htmx && typeof window.htmx.ajax === 'function') {
      window.htmx.ajax('GET', href, { target: 'body', swap: 'innerHTML', pushUrl: true });
    } else {
      window.location.href = href;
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
    if (mode && typeof mode === 'string') {
      applyTheme(mode);
    }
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
    initAvatarFallbacks(targetPane);
  });

  initOverview();
  initSearchPage();
  initTopicActions();
  initNotificationDrawer();
  initNotificationBadgePoller();
  initWebVitals();
  applyStoredStates();
  bindFormValidation();
  initBlogHero(document);
  mountModules(document);

  document.addEventListener('htmx:beforeCleanupElement', (event) => {
    const el = event.target;
    if (el && typeof el.dispatchEvent === 'function') {
      el.dispatchEvent(new CustomEvent('app:cleanup', { bubbles: false }));
    }
    if (el instanceof Element || el instanceof Document) {
      unmountModules(el);
    }
  });

  document.addEventListener('htmx:afterSettle', (event) => {
    const target = event.target instanceof Element ? event.target : document;
    initAvatarFallbacks(target);
    initBlogHero(target);
  });

  document.addEventListener('htmx:historyRestore', () => {
    initBlogHero(document);
    mountModules(document);
  });

  document.addEventListener('htmx:afterSwap', (event) => {
    const target = event.target instanceof Element ? event.target : document;
    initOverview(target);
    initSearchPage(target);
    initAvatarFallbacks(target);
    applyStoredStates(target);
    bindFormValidation(target);
    initBlogHero(target);
    mountModules(target);
    window.ThemeManager?.syncControls(target);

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

    if (event.detail?.boosted || event.detail?.target?.id === 'main-content' || event.detail?.target === document.body) {
      window.scrollTo({ top: 0, behavior: 'instant' });
    }
  });
};

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initApp);
} else {
  initApp();
}
