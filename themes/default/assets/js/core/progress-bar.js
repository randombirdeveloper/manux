import { resetNavigationInteractionState } from './interaction-state.js';
import { AppEvent, HtmxEvent, HttpHeaderName, HttpStatus, PageNavigationTimeoutMs } from './navigation-constants.js';
import {
  isPageNavigation,
  requestMethod,
  requestUrl,
  responseStatus,
} from './htmx-request-info.js';
import {
  handleNavigationErrorPolicy,
  clearFallbackAttempt,
} from '../navigation/navigation-error-policy.js';

const NAVIGATION_TIMEOUT_MS = 30000;
const LOADING_DELAY_MS = 200;
const FINISH_HOLD_MS = 250;
const ERROR_HOLD_MS = 500;
const BAR_STATES = ['is-active', 'is-loading', 'is-swapping', 'is-finished', 'is-error'];

const byId = (id) => document.getElementById(id);

const getLoadingText = () => {
  const loaderEl = byId('spa-center-loader');
  if (loaderEl?.dataset.loadingText) return loaderEl.dataset.loadingText;
  const labelSpan = loaderEl?.querySelector('[data-loading-label], span');
  if (labelSpan?.textContent?.trim()) return labelSpan.textContent.trim();
  const metaEl = document.querySelector('[data-loading-text]');
  return metaEl?.getAttribute('data-loading-text') || '';
};

const getCenterLoader = () => {
  let el = byId('spa-center-loader');
  if (!el && document.body) {
    el = document.createElement('div');
    el.id = 'spa-center-loader';
    el.className = 'spa-center-loader';
    el.setAttribute('aria-live', 'polite');
    el.setAttribute('aria-hidden', 'true');
    el.setAttribute('hx-preserve', 'true');
    el.setAttribute('data-loading-text', getLoadingText());
    const spinner = document.createElement('span');
    spinner.className = 'spa-center-loader__spinner';
    spinner.setAttribute('aria-hidden', 'true');
    el.appendChild(spinner);
    document.body.appendChild(el);
  }
  return el;
};

const setLoaderVisible = (visible) => {
  const loader = visible ? getCenterLoader() : byId('spa-center-loader');
  if (!loader) return;
  loader.classList.toggle('is-visible', visible);
  loader.setAttribute('aria-hidden', visible ? 'false' : 'true');
};

const clearNavigationVisualState = () => {
  document.body?.classList.remove('is-page-transitioning', 'is-page-assets-pending');
  const mainEl = byId('main-content');
  if (mainEl) {
    mainEl.removeAttribute('aria-busy');
    mainEl.removeAttribute('inert');
    mainEl.classList.remove('page-content-pending', 'page-content-swapping', 'page-content-leaving');
  }
  setLoaderVisible(false);
};

const beginNavigationVisualState = () => {
  document.body?.classList.add('is-page-transitioning');
  const mainEl = byId('main-content');
  if (mainEl) {
    mainEl.setAttribute('aria-busy', 'true');
    mainEl.classList.remove('page-content-swapping');
  }
  setLoaderVisible(true);
};

export const setupProgressBar = () => {
  if (typeof document === 'undefined') return;
  if (document.__spaProgressBarBound) return;
  document.__spaProgressBarBound = true;

  let activeNavId = 0;
  let currentNavId = 0;
  let navStartTime = 0;
  let activeNavUrl = '';
  const timers = { loading: null, finish: null, error: null, timeout: null };

  const getBar = () => byId('spa-progress-bar');

  const clearAllTimers = () => {
    Object.keys(timers).forEach((key) => {
      clearTimeout(timers[key]);
      timers[key] = null;
    });
  };

  const resetBar = (bar) => {
    bar?.classList.remove(...BAR_STATES);
    resetNavigationInteractionState();
    clearNavigationVisualState();
  };

  const abandonNavigation = () => {
    clearAllTimers();
    resetBar(getBar());
    activeNavId = 0;
  };

  const isStaleRequest = (ctx) => ctx?.navigationId && ctx.navigationId !== activeNavId;

  const showErrorState = () => {
    const bar = getBar();
    resetNavigationInteractionState();
    if (!bar) return;
    const thisNavId = activeNavId;
    clearAllTimers();
    bar.classList.remove('is-active', 'is-loading', 'is-swapping', 'is-finished');
    bar.classList.add('is-error');
    timers.error = setTimeout(() => {
      if (activeNavId === thisNavId) {
        resetBar(bar);
        activeNavId = 0;
      }
    }, ERROR_HOLD_MS);
  };

  const handleFailure = (ctx, errorDetail = null) => {
    if (!ctx || ctx.superseded || isStaleRequest(ctx)) return;
    if (isPageNavigation(ctx) || document.body?.classList.contains('is-page-transitioning')) {
      showErrorState();
    }
    handleNavigationErrorPolicy(ctx, errorDetail);
  };

  const finishNavigation = (targetNavId) => {
    resetNavigationInteractionState();
    clearNavigationVisualState();
    if (activeNavUrl) {
      clearFallbackAttempt(activeNavUrl);
    }
    const bar = getBar();
    if (!bar) {
      clearAllTimers();
      activeNavId = 0;
      return;
    }

    const thisNavId = targetNavId || activeNavId;
    const remaining = Math.max(0, LOADING_DELAY_MS - (Date.now() - navStartTime));
    clearTimeout(timers.loading);
    clearTimeout(timers.timeout);
    timers.timeout = null;
    timers.finish = setTimeout(() => {
      if (activeNavId !== thisNavId) return;
      bar.classList.remove('is-loading', 'is-swapping');
      bar.classList.add('is-finished');
      timers.finish = setTimeout(() => {
        if (activeNavId === thisNavId) {
          resetBar(bar);
          activeNavId = 0;
        }
      }, FINISH_HOLD_MS);
    }, remaining);
  };

  document.addEventListener(AppEvent.beforePageChange, (event) => {
    const eventNavId = event.detail?.navigationId;
    if (eventNavId) {
      currentNavId = Math.max(currentNavId, eventNavId);
      activeNavId = Math.max(activeNavId, eventNavId);
    }
    beginNavigationVisualState();
    const bar = getBar();
    bar?.classList.remove('is-finished', 'is-error');
    bar?.classList.add('is-active', 'is-loading');
  });

  document.addEventListener(HtmxEvent.beforeRequest, (event) => {
    const ctx = event.detail?.ctx;
    const bar = getBar();
    if (!isPageNavigation(ctx) || !bar) return;

    clearAllTimers();
    bar.classList.remove(...BAR_STATES);

    const sharedNavId = window.NavigationAssetManager?.getActiveNavigationId?.() || 0;
    const navId = ctx.navigationId || sharedNavId || (++currentNavId);
    currentNavId = Math.max(currentNavId, navId);
    activeNavId = navId;
    activeNavUrl = requestUrl(ctx);
    navStartTime = Date.now();
    ctx.navigationId = navId;

    beginNavigationVisualState();
    bar.classList.add('is-active');

    timers.loading = setTimeout(() => {
      if (activeNavId === navId && bar.classList.contains('is-active') && !bar.classList.contains('is-finished')) {
        bar.classList.add('is-loading');
      }
    }, LOADING_DELAY_MS);

    timers.timeout = setTimeout(() => {
      if (activeNavId === navId) handleFailure(ctx, true);
    }, NAVIGATION_TIMEOUT_MS);
  });

  document.addEventListener(HtmxEvent.beforeSwap, (event) => {
    const ctx = event.detail?.ctx;
    if (isStaleRequest(ctx)) {
      event.preventDefault();
      return;
    }
    clearTimeout(timers.timeout);
    timers.timeout = null;
    if (!isPageNavigation(ctx)) return;

    const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion) {
      byId('main-content')?.classList.add('page-content-pending');
      document.body?.classList.add('is-page-assets-pending');
    }
    setLoaderVisible(true);
    getBar()?.classList.add('is-swapping');
  });

  document.addEventListener(HtmxEvent.afterSwap, (event) => {
    const ctx = event.detail?.ctx;
    if (!isPageNavigation(ctx) || isStaleRequest(ctx) || !getBar()) return;

    const mainEl = byId('main-content');
    if (mainEl) {
      mainEl.classList.remove('page-content-swapping', 'page-content-leaving');
      mainEl.classList.add('page-content-pending');
    }
    document.body?.classList.add('is-page-assets-pending');
    setLoaderVisible(true);
  });

  document.addEventListener(AppEvent.pageReady, (event) => {
    const eventNavId = event.detail?.navigationId;
    if (activeNavId && eventNavId && eventNavId < activeNavId) return;
    const mainEl = byId('main-content');
    finishNavigation(eventNavId || activeNavId);
    if (mainEl) {
      void mainEl.offsetWidth;
      mainEl.classList.add('page-content-swapping');
    }
  });

  document.addEventListener(HtmxEvent.responseError, (event) => {
    const ctx = event.detail?.ctx;
    handleFailure(ctx, event.detail);
  });

  document.addEventListener(HtmxEvent.error, (event) => {
    const ctx = event.detail?.ctx;
    if (!ctx) return;
    const aborted = event.detail?.error?.name === 'AbortError';
    if (aborted && ctx.superseded) {
      if (isPageNavigation(ctx) && !isStaleRequest(ctx)) abandonNavigation();
      return;
    }
    handleFailure(ctx, event.detail);
  });

  window.addEventListener('pageshow', (event) => {
    if (event.persisted) abandonNavigation();
  });
};

document.addEventListener(HtmxEvent.configRequest, (event) => {
  const ctx = event.detail?.ctx;
  if (!ctx?.request) return;
  const token = document.querySelector('meta[name="csrf-token"]');
  if (token) {
    ctx.request.headers[HttpHeaderName.csrfToken] = token.content;
  }
  if (isPageNavigation(ctx) && requestMethod(ctx) === 'GET') {
    ctx.request.timeout = PageNavigationTimeoutMs;
  }
});
