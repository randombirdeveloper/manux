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
import { setupProgressBar } from './progress-bar.js';
import { setupPaginationNavigation } from './pagination-navigation.js';
import { bindFormValidation, applyStoredStates } from './app-helpers.js';
import { registerPageModule, mountModules, unmountModules } from './page-module-registry.js';
import { initInstantPreload } from '../navigation/instant-preload.js';
import { initBlogHero, unmountBlogHero } from '../blog-hero.js';
import { initAppAlerts } from './app-alerts.js';
import { initAppUiEvents } from './app-ui-events.js';
import { initAppFormActions } from './app-form-actions.js';
import { initHtmxLifecycle } from './htmx-lifecycle.js';
import { initCustomSelects } from './custom-select.js';
import { initHtmxIdiomorph } from './htmx-idiomorph.js';
import { setNavigationBusy } from './interaction-state.js';
import { initTooltips } from '../common/tooltip-manager.js';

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

if (typeof window !== 'undefined') {
  if (typeof console !== 'undefined' && console.error) {
    const originalConsoleError = console.error;
    console.error = function (...args) {
      if (args.length === 1 && (args[0] === 'htmx:sendAbort' || args[0] === 'htmx:afterRequest')) {
        return;
      }
      originalConsoleError.apply(console, args);
    };
  }

  document.addEventListener('htmx:error', (evt) => {
    const err = evt.detail?.errorInfo?.error;
    if (err === 'htmx:sendAbort' || err === 'htmx:afterRequest') {
      evt.preventDefault?.();
    }
  });
}

const configureHtmx = () => {
  if (typeof window !== 'undefined' && window.htmx) {
    if (!window.htmx.config) {
      window.htmx.config = {};
    }
    window.htmx.config.defaultSwapStyle = 'innerHTML';
    window.htmx.config.allowScriptTags = false;
    window.htmx.config.includeIndicatorStyles = false;
    window.htmx.config.refreshOnHistoryMiss = true;
    window.htmx.config.historyCacheSize = 20;
  }
};

if (typeof window !== 'undefined') {
  configureHtmx();
  document.addEventListener('htmx:configRequest', configureHtmx);
}

registerPageModule('blog-hero', {
  selector: '[data-blog-hero="true"], [data-blog-slider="true"]',
  mount: (root) => initBlogHero(root),
  unmount: (root) => unmountBlogHero(root)
});

export { configureHtmx, setupProgressBar, setupPaginationNavigation, mountModules, unmountModules, initInstantPreload, initBlogHero, unmountBlogHero, initCustomSelects };

const initApp = () => {
  configureHtmx();
  setupProgressBar();
  setupPaginationNavigation();
  initInstantPreload();
  initAvatarFallbacks(document);
  initCustomSelects(document);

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

  initAppAlerts();
  initAppUiEvents();
  initAppFormActions();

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
  initTooltips();

  initHtmxIdiomorph();
  initHtmxLifecycle();
};

document.addEventListener('click', (e) => {
  const link = e.target.closest('a[href]');
  if (!link || link.target === '_blank' || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button !== 0) return;
  const href = link.getAttribute('href');
  if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;
  try {
    const url = new URL(href, window.location.href);
    const adminPrefix = window.__appConfig?.adminPrefix || 'admin';
    const isFullNav = link.getAttribute('data-full-navigation') === 'true'
      || (url.origin === window.location.origin && (url.pathname === '/' + adminPrefix || url.pathname.startsWith('/' + adminPrefix + '/')));

    if (isFullNav) {
      const bar = document.getElementById('spa-progress-bar');
      if (bar) {
        bar.classList.remove('is-finished', 'is-error');
        bar.classList.add('is-active', 'is-loading');
      }
      const centerLoader = document.getElementById('spa-center-loader');
      if (centerLoader) {
        centerLoader.classList.add('is-visible');
        centerLoader.setAttribute('aria-hidden', 'false');
      }
      if (typeof document !== 'undefined' && document.body) {
        document.body.classList.add('is-page-transitioning');
      }
      setNavigationBusy();
    }
  } catch (_) {}
}, true);

document.addEventListener('click', (e) => {
  const card = e.target.closest('.category-card[data-href], .forum-row[data-href]');
  if (!card) return;
  if (document.body.classList.contains('live-designer-open')) return;
  const interactive = e.target.closest('a, button, input, select, textarea, [role="button"]');
  if (interactive && interactive !== card) return;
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
    const mainTarget = document.querySelector('#main-content') ? '#main-content' : 'body';
    window.htmx.ajax('GET', href, { target: mainTarget, select: mainTarget, swap: 'innerHTML', pushUrl: true, headers: { 'HX-Boosted': 'true' } });
  } else {
    window.location.href = href;
  }
});

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initApp);
} else {
  initApp();
}
