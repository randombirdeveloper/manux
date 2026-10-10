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

registerPageModule('blog-hero', {
  selector: '[data-blog-hero="true"], [data-blog-slider="true"]',
  mount: (root) => initBlogHero(root),
  unmount: (root) => unmountBlogHero(root)
});

export { setupProgressBar, mountModules, unmountModules, initInstantPreload, initBlogHero, unmountBlogHero, initCustomSelects };

const initApp = () => {
  setupProgressBar();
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

  document.addEventListener('click', (e) => {
    const card = e.target.closest('.category-card[data-href], .forum-row[data-href]');
    if (card && !e.target.closest('a, button, input, textarea, select')) {
      const href = card.getAttribute('data-href');
      if (href) {
        window.location.href = href;
      }
    }
  });

  initHtmxIdiomorph();
  initHtmxLifecycle();
};

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initApp);
} else {
  initApp();
}
