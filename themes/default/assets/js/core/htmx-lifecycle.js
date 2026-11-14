import { mountModules, unmountModules } from './page-module-registry.js';
import { initAvatarFallbacks } from '../common/avatar-fallback.js';
import { initBlogHero } from '../blog-hero.js';
import { initOverview } from './overview.js';
import { initSearchPage } from '../search.js';
import { applyStoredStates, bindFormValidation } from './app-helpers.js';
import { resetNavigationInteractionState } from './interaction-state.js';
import { AppEvent, HtmxEvent } from './navigation-constants.js';
import { swapTargetOf } from './htmx-request-info.js';

const announcePageChange = () => {
  const announcer = document.getElementById('page-announcer');
  if (announcer) {
    announcer.textContent = document.title;
  }
  const main = document.getElementById('main-content');
  if (main) {
    if (!main.hasAttribute('tabindex')) {
      main.setAttribute('tabindex', '-1');
    }
    main.focus({ preventScroll: true });
  }
};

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

  document.addEventListener(AppEvent.beforePageChange, (event) => {
    resetNavigationInteractionState();
    const root = event.detail?.rootElement || document.getElementById('main-content') || document.body;
    if (root && typeof root.dispatchEvent === 'function') {
      root.dispatchEvent(new CustomEvent(AppEvent.cleanup, { bubbles: false }));
    }
    if (root instanceof Element || root instanceof Document) {
      unmountModules(root);
    }
  });

  document.addEventListener(AppEvent.pageReady, (event) => {
    resetNavigationInteractionState();
    const transitionType = event.detail?.transitionType;
    if (transitionType === 'htmx') {
      window.scrollTo({ top: 0, behavior: 'instant' });
    }
    if (transitionType === 'htmx' || transitionType === 'history') {
      announcePageChange();
    }
    if (transitionType === 'history') {
      document.dispatchEvent(new CustomEvent(AppEvent.historyRestored, { detail: event.detail }));
    }
  });

  document.addEventListener(HtmxEvent.beforeCleanup, (event) => {
    const el = event.target;
    if (el && typeof el.dispatchEvent === 'function') {
      el.dispatchEvent(new CustomEvent(AppEvent.cleanup, { bubbles: false }));
    }
    if (el instanceof Element || el instanceof Document) {
      unmountModules(el);
    }
  });

  document.addEventListener(HtmxEvent.afterSwap, (event) => {
    applyStoredStates(swapTargetOf(event) ?? document);
  });

  document.addEventListener(HtmxEvent.afterSettle, (event) => {
    const target = event.target instanceof Element ? event.target : document;
    initAvatarFallbacks(target);
    initBlogHero(target);
    applyStoredStates(target);
  });

};
