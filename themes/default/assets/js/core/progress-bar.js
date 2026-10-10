import { resetNavigationInteractionState, setNavigationBusy } from './interaction-state.js';

export const setupProgressBar = () => {
  if (typeof document === 'undefined') return;
  if (document.__spaProgressBarBound) return;
  document.__spaProgressBarBound = true;

  let activeNavId = 0;
  let currentNavId = 0;
  let navStartTime = 0;
  let loadingTimer = null;
  let finishTimer = null;
  let errorTimer = null;
  let timeoutTimer = null;
  let centerLoaderTimer = null;
  const navigationIdsByRequest = new WeakMap();
  const NAVIGATION_TIMEOUT_MS = 15000;

  const getBar = () => (typeof document !== 'undefined' ? document.getElementById('spa-progress-bar') : null);

  const getLoadingText = () => {
    if (typeof document === 'undefined') return '';
    const loaderEl = document.getElementById('spa-center-loader');
    if (loaderEl && loaderEl.dataset.loadingText) {
      return loaderEl.dataset.loadingText;
    }
    const labelSpan = loaderEl?.querySelector('[data-loading-label], span');
    if (labelSpan && labelSpan.textContent?.trim()) {
      return labelSpan.textContent.trim();
    }
    const metaEl = document.querySelector('[data-loading-text]');
    if (metaEl) {
      const val = metaEl.getAttribute('data-loading-text') || metaEl.dataset?.loadingText;
      if (val) return val;
    }
    return '';
  };

  const getCenterLoader = () => {
    let el = document.getElementById('spa-center-loader');
    if (!el && typeof document !== 'undefined' && document.body) {
      el = document.createElement('div');
      el.id = 'spa-center-loader';
      el.className = 'spa-center-loader';
      el.setAttribute('aria-live', 'polite');
      el.setAttribute('aria-hidden', 'true');
      el.setAttribute('hx-preserve', 'true');
      const text = getLoadingText();
      el.setAttribute('data-loading-text', text);
      el.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i><span data-loading-label>' + text + '</span>';
      document.body.appendChild(el);
    }
    return el;
  };

  const resetBar = (bar) => {
    if (bar) {
      bar.classList.remove('is-active', 'is-loading', 'is-swapping', 'is-finished', 'is-error');
    }
    resetNavigationInteractionState();
    const centerLoader = typeof document !== 'undefined' ? document.getElementById('spa-center-loader') : null;
    if (centerLoader) {
      centerLoader.classList.remove('is-visible');
    }
  };

  const isPageNavigation = (detail) => {
    if (!detail) return false;
    if (detail.boosted === true || detail.requestConfig?.boosted === true) {
      return true;
    }
    const target = detail.target;
    if (!target) return false;
    const isMainTarget =
      target === document.body ||
      target.id === 'main-content' ||
      target.tagName?.toLowerCase() === 'body' ||
      (target.classList && target.classList.contains('site-main'));

    if (isMainTarget && !detail.elt?.hasAttribute('hx-target')) {
      return true;
    }
    return false;
  };

  const clearAllTimers = () => {
    if (loadingTimer) {
      clearTimeout(loadingTimer);
      loadingTimer = null;
    }
    if (finishTimer) {
      clearTimeout(finishTimer);
      finishTimer = null;
    }
    if (errorTimer) {
      clearTimeout(errorTimer);
      errorTimer = null;
    }
    if (timeoutTimer) {
      clearTimeout(timeoutTimer);
      timeoutTimer = null;
    }
    if (centerLoaderTimer) {
      clearTimeout(centerLoaderTimer);
      centerLoaderTimer = null;
    }
  };

  const handleError = (event) => {
    const status = event.detail?.xhr?.status;
    const isActivePageNavigation = isPageNavigation(event.detail) || document.body?.classList.contains('is-page-transitioning');
    if (isActivePageNavigation) {
      const requestNavId = event.detail?.__progressNavId
        ?? event.detail?.requestConfig?.__progressNavId
        ?? (event.detail?.xhr && typeof event.detail.xhr === 'object' ? navigationIdsByRequest.get(event.detail.xhr) : undefined);
      if (!requestNavId || requestNavId === activeNavId) {
        const bar = getBar();
        resetNavigationInteractionState();
        if (bar) {
          const thisNavId = activeNavId;
          clearAllTimers();

          bar.classList.remove('is-active', 'is-loading', 'is-swapping', 'is-finished');
          bar.classList.add('is-error');

          errorTimer = setTimeout(() => {
            if (activeNavId === thisNavId) {
              resetBar(bar);
              activeNavId = 0;
            }
          }, 500);
        }
      }
    }

    if (!status || status >= 500 || event.type === 'htmx:sendError' || event.type === 'htmx:timeout') {
      const swalConfig = typeof document !== 'undefined' ? (document.querySelector('[data-swal-config]')?.dataset || {}) : {};
      const errorMsg = swalConfig.swalReportFail || swalConfig.swalError || '';
      if (errorMsg && typeof window !== 'undefined' && typeof window.Swal !== 'undefined' && typeof window.Swal.fire === 'function') {
        window.Swal.fire({
          icon: 'error',
          title: errorMsg,
          toast: true,
          position: 'top-end',
          showConfirmButton: false,
          timer: 4000
        });
      }
    }
  };

  const finishNavigation = (targetNavId) => {
    resetNavigationInteractionState();
    const bar = getBar();
    if (!bar) {
      clearAllTimers();
      activeNavId = 0;
      return;
    }

    const thisNavId = targetNavId || activeNavId;
    const elapsed = Date.now() - navStartTime;
    const remaining = Math.max(0, 200 - elapsed);

    clearTimeout(loadingTimer);
    if (centerLoaderTimer) {
      clearTimeout(centerLoaderTimer);
      centerLoaderTimer = null;
    }
    if (timeoutTimer) {
      clearTimeout(timeoutTimer);
      timeoutTimer = null;
    }

    const centerLoader = document.getElementById('spa-center-loader');
    if (centerLoader) {
      centerLoader.classList.remove('is-visible');
    }

    finishTimer = setTimeout(() => {
      if (activeNavId !== thisNavId) return;
      bar.classList.remove('is-loading', 'is-swapping');
      bar.classList.add('is-finished');

      finishTimer = setTimeout(() => {
        if (activeNavId === thisNavId) {
          resetBar(bar);
          activeNavId = 0;
        }
      }, 250);
    }, remaining);
  };

  const handleAbort = (event) => {
    if (!isPageNavigation(event.detail)) return;
    const requestNavId = event.detail?.__progressNavId
      ?? event.detail?.requestConfig?.__progressNavId
      ?? (event.detail?.xhr && typeof event.detail.xhr === 'object' ? navigationIdsByRequest.get(event.detail.xhr) : undefined);
    if (requestNavId && requestNavId !== activeNavId) return;

    clearAllTimers();
    const bar = getBar();
    resetBar(bar);
    activeNavId = 0;
  };

  const resetOnInterrupt = () => {
    clearAllTimers();
    const bar = getBar();
    resetBar(bar);
    activeNavId = 0;
  };

  document.addEventListener('htmx:beforeRequest', (event) => {
    if (!isPageNavigation(event.detail)) return;
    const bar = getBar();
    if (!bar) return;

    clearAllTimers();
    resetBar(bar);

    const navId = ++currentNavId;
    activeNavId = navId;
    navStartTime = Date.now();
    if (event.detail) {
      event.detail.__progressNavId = navId;
      if (event.detail.requestConfig) {
        event.detail.requestConfig.__progressNavId = navId;
      }
      if (event.detail.xhr && typeof event.detail.xhr === 'object') {
        navigationIdsByRequest.set(event.detail.xhr, navId);
      }
    }

    if (typeof document !== 'undefined' && document.body) {
      document.body.classList.add('is-page-transitioning');
    }
    setNavigationBusy();
    bar.classList.add('is-active');

    centerLoaderTimer = setTimeout(() => {
      if (activeNavId === navId && !bar.classList.contains('is-finished')) {
        const centerLoader = getCenterLoader();
        if (centerLoader) {
          centerLoader.classList.add('is-visible');
        }
      }
    }, 150);

    loadingTimer = setTimeout(() => {
      if (activeNavId === navId && bar.classList.contains('is-active') && !bar.classList.contains('is-finished')) {
        bar.classList.add('is-loading');
      }
    }, 200);

    timeoutTimer = setTimeout(() => {
      if (activeNavId === navId) {
        handleError({
          detail: {
            __progressNavId: navId,
            xhr: { status: 408 },
            target: event.detail?.target,
            boosted: event.detail?.boosted
          },
          type: 'htmx:timeout'
        });
      }
    }, NAVIGATION_TIMEOUT_MS);
  });

  document.addEventListener('htmx:beforeSwap', (event) => {
    const status = event.detail?.xhr?.status;
    const isBoosted = Boolean(event.detail?.boosted || event.detail?.requestConfig?.boosted);
    const isMainTarget = event.detail?.target === document.body || event.detail?.target?.id === 'main-content';

    const requestNavId = event.detail?.__progressNavId
      ?? event.detail?.requestConfig?.__progressNavId
      ?? (event.detail?.xhr && typeof event.detail.xhr === 'object' ? navigationIdsByRequest.get(event.detail.xhr) : undefined);

    if (requestNavId && requestNavId !== activeNavId) {
      if (event.detail) {
        event.detail.shouldSwap = false;
      }
      return;
    }

    if (status === 403 || status === 404) {
      if (isBoosted || isMainTarget) {
        event.detail.shouldSwap = true;
        event.detail.isError = false;
        const requestPath = event.detail?.pathInfo?.requestPath || event.detail?.requestConfig?.path;
        if (requestPath && (isBoosted || isMainTarget) && typeof window !== 'undefined' && window.history?.pushState) {
          window.history.pushState({}, '', requestPath);
        }
      }
    }

    if (!isPageNavigation(event.detail)) return;

    const bar = getBar();
    if (!bar) return;
    bar.classList.add('is-swapping');
  });

  document.addEventListener('htmx:afterSwap', (event) => {
    if (!isPageNavigation(event.detail)) return;
    const requestNavId = event.detail?.__progressNavId
      ?? event.detail?.requestConfig?.__progressNavId
      ?? (event.detail?.xhr && typeof event.detail.xhr === 'object' ? navigationIdsByRequest.get(event.detail.xhr) : undefined);
    if (requestNavId && requestNavId !== activeNavId) return;

    const bar = getBar();
    if (!bar) return;

    const mainEl = typeof document !== 'undefined' ? document.getElementById('main-content') : null;
    if (mainEl) {
      mainEl.classList.remove('page-content-swapping');
      void mainEl.offsetWidth;
      mainEl.classList.add('page-content-swapping');
    }
  });

  document.addEventListener('app:pageReady', (event) => {
    const eventNavId = event.detail?.navigationId;
    if (eventNavId && activeNavId && eventNavId !== activeNavId) {
      return;
    }
    finishNavigation(eventNavId);
  });

  document.addEventListener('htmx:responseError', handleError);
  document.addEventListener('htmx:sendError', handleError);
  document.addEventListener('htmx:timeout', handleError);
  document.addEventListener('htmx:swapError', handleError);

  document.addEventListener('htmx:abort', handleAbort);
  document.addEventListener('htmx:sendAbort', handleAbort);

  document.addEventListener('htmx:historyRestore', resetOnInterrupt);
  window.addEventListener('popstate', resetOnInterrupt);
  window.addEventListener('pageshow', resetOnInterrupt);
};

document.addEventListener('htmx:configRequest', (event) => {
  const token = document.querySelector('meta[name="csrf-token"]');
  if (token && event.detail && event.detail.headers) {
    event.detail.headers['X-CSRF-Token'] = token.content;
  }
});
