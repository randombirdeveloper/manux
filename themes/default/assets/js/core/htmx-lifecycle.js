import { mountModules, unmountModules } from './page-module-registry.js';
import { initAvatarFallbacks } from '../common/avatar-fallback.js';
import { initBlogHero } from '../blog-hero.js';
import { initOverview } from './overview.js';
import { initSearchPage } from '../search.js';
import { applyStoredStates, bindFormValidation } from './app-helpers.js';

export const initHtmxLifecycle = () => {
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

    document.querySelectorAll('[data-dropdown].open, .dropdown.open, .modal:not(.hidden)').forEach((el) => {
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
