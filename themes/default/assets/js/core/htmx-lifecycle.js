import { mountModules, unmountModules } from './page-module-registry.js';
import { initAvatarFallbacks } from '../common/avatar-fallback.js';
import { initBlogHero } from '../blog-hero.js';
import { initOverview } from './overview.js';
import { initSearchPage } from '../search.js';
import { applyStoredStates, bindFormValidation } from './app-helpers.js';
import { resetNavigationInteractionState } from './interaction-state.js';

export const initHtmxLifecycle = () => {
  window.preparePageForCommit = async (rootElement) => {
    const target = rootElement instanceof Element || rootElement instanceof Document ? rootElement : document;
    initOverview(target);
    initSearchPage(target);
    initAvatarFallbacks(target);
    applyStoredStates(target);
    bindFormValidation(target);
    initBlogHero(target);
    await mountModules(target);
    window.ThemeManager?.syncControls(target);
  };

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
    if (event.detail?.transitionType === 'htmx') {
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

  document.addEventListener('htmx:afterSwap', (event) => {
    const target = event.target instanceof Element ? event.target : document;
    applyStoredStates(target);
  });

  document.addEventListener('htmx:historyRestore', () => {
    initOverview(document);
    initSearchPage(document);
    initAvatarFallbacks(document);
    applyStoredStates(document);
    bindFormValidation(document);
    initBlogHero(document);
  });

  document.addEventListener('htmx:afterSettle', (event) => {
    const target = event.target instanceof Element ? event.target : document;
    initAvatarFallbacks(target);
    initBlogHero(target);
    applyStoredStates(target);
  });

};
