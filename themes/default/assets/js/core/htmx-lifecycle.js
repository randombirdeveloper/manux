import { mountModules, unmountModules } from './page-module-registry.js';
import { initAvatarFallbacks } from '../common/avatar-fallback.js';
import { initBlogHero } from '../blog-hero.js';
import { initOverview } from './overview.js';
import { initSearchPage } from '../search.js';
import { applyStoredStates, bindFormValidation } from './app-helpers.js';
import { resetNavigationInteractionState } from './interaction-state.js';

export const initHtmxLifecycle = () => {
  document.addEventListener('app:beforePageChange', (event) => {
    resetNavigationInteractionState();
    const root = event.detail?.rootElement || document.getElementById('main-content') || document.body;
    if (root && typeof root.dispatchEvent === 'function') {
      root.dispatchEvent(new CustomEvent('app:cleanup', { bubbles: false }));
    }
    if (root instanceof Element || root instanceof Document) {
      unmountModules(root);
    }
  });

  document.addEventListener('app:pageReady', (event) => {
    resetNavigationInteractionState();
    const target = event.detail?.rootElement instanceof Element ? event.detail.rootElement : document;
    initOverview(target);
    initSearchPage(target);
    initAvatarFallbacks(target);
    applyStoredStates(target);
    bindFormValidation(target);
    initBlogHero(target);
    mountModules(target);
    window.ThemeManager?.syncControls(target);

    if (event.detail?.transitionType === 'htmx' || event.detail?.targetUrl) {
      window.scrollTo({ top: 0, behavior: 'instant' });
    }
  });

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
    resetNavigationInteractionState();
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

  });
};
