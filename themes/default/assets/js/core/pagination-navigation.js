export const isPaginationNavigation = (detail) => {
  if (!detail) return false;
  if (detail.__paginationNavigation === true || detail.requestConfig?.__paginationNavigation === true) {
    return true;
  }
  if (detail.xhr && typeof detail.xhr === 'object' && paginationRequests.has(detail.xhr)) {
    return true;
  }
  const elt = detail.elt;
  if (!elt) return false;
  return Boolean(
    elt.matches?.('[data-pagination-nav="true"], [data-pagination-nav], [data-category-pagination="true"], [data-pagination-link="true"]') ||
    elt.closest?.('[data-pagination-nav="true"], [data-pagination-nav], [data-category-pagination="true"], [data-pagination-link="true"]')
  );
};

const paginationRequests = new WeakSet();

const markPaginationNavigation = (detail) => {
  if (!detail) return;
  detail.__paginationNavigation = true;
  if (detail.requestConfig && typeof detail.requestConfig === 'object') {
    detail.requestConfig.__paginationNavigation = true;
  }
  if (detail.xhr && typeof detail.xhr === 'object') {
    paginationRequests.add(detail.xhr);
  }
};

export const getCenterLoader = () => {
  let el = typeof document !== 'undefined' ? document.getElementById('spa-center-loader') : null;
  if (!el && typeof document !== 'undefined' && document.body) {
    el = document.createElement('div');
    el.id = 'spa-center-loader';
    el.className = 'spa-center-loader';
    el.setAttribute('aria-live', 'polite');
    el.setAttribute('aria-hidden', 'true');
    el.setAttribute('hx-preserve', 'true');
    const loadingText = document.querySelector('[data-loading-text]')?.getAttribute('data-loading-text') || '';
    el.setAttribute('data-loading-text', loadingText);
    el.innerHTML = '<span class="spa-center-loader__spinner" aria-hidden="true"></span>';
    document.body.appendChild(el);
  }
  return el;
};

export const showCenterLoader = () => {
  const loader = getCenterLoader();
  if (loader) {
    loader.classList.add('is-visible');
    loader.setAttribute('aria-hidden', 'false');
  }
};

export const hideCenterLoader = () => {
  if (typeof document !== 'undefined' && document.body?.classList.contains('is-page-transitioning')) return;
  const loader = typeof document !== 'undefined' ? document.getElementById('spa-center-loader') : null;
  if (loader) {
    loader.classList.remove('is-visible');
    loader.setAttribute('aria-hidden', 'true');
  }
};

const scrollToDocumentTop = () => {
  if (typeof window === 'undefined' || typeof window.scrollTo !== 'function') return;
  try {
    window.scrollTo({ top: 0, left: 0, behavior: 'instant' });
  } catch (_) {
    window.scrollTo(0, 0);
  }
  if (typeof document !== 'undefined') {
    document.documentElement.scrollTop = 0;
    document.body.scrollTop = 0;
  }
};

let isPaginationLocked = false;
let currentlyLockedButtons = [];

export const getPaginationLockState = () => isPaginationLocked;

export const lockPaginationButtons = (targetEl) => {
  const container = targetEl || (typeof document !== 'undefined' ? (document.getElementById('thread-list-region') || document) : null);
  if (!container || !container.querySelectorAll) return;

  const buttons = container.querySelectorAll(
    '[data-pagination-nav], [data-category-pagination], [data-pagination-link], .pagination a, .pagination-nav a'
  );
  currentlyLockedButtons = Array.from(buttons);
  currentlyLockedButtons.forEach((btn) => {
    btn.setAttribute('aria-disabled', 'true');
    btn.classList.add('is-disabled');
    btn.style.pointerEvents = 'none';
  });
  isPaginationLocked = true;
};

export const unlockPaginationButtons = () => {
  if (currentlyLockedButtons && currentlyLockedButtons.length > 0) {
    currentlyLockedButtons.forEach((btn) => {
      btn.removeAttribute('aria-disabled');
      btn.classList.remove('is-disabled');
      btn.style.pointerEvents = '';
    });
    currentlyLockedButtons = [];
  }
  const region = typeof document !== 'undefined' ? document.getElementById('thread-list-region') : null;
  if (region && region.querySelectorAll) {
    region.querySelectorAll('[data-pagination-nav], [data-category-pagination], [data-pagination-link], .pagination a, .pagination-nav a').forEach((btn) => {
      btn.removeAttribute('aria-disabled');
      btn.classList.remove('is-disabled');
      btn.style.pointerEvents = '';
    });
  }
  isPaginationLocked = false;
};

export const resetPaginationState = () => {
  hideCenterLoader();
  unlockPaginationButtons();
  isPaginationLocked = false;
};

export const setupPaginationNavigation = () => {
  if (typeof document === 'undefined') return;
  if (document.__paginationNavigationBound) return;
  document.__paginationNavigationBound = true;

  document.addEventListener('htmx:beforeRequest', (event) => {
    if (!isPaginationNavigation(event.detail)) return;

    markPaginationNavigation(event.detail);

    if (isPaginationLocked) {
      event.preventDefault();
      if (event.detail.xhr && typeof event.detail.xhr.abort === 'function') {
        try {
          event.detail.xhr.abort();
        } catch (_) {}
      }
      return;
    }

    showCenterLoader();
    lockPaginationButtons(event.detail.target);
  });

  document.addEventListener('htmx:afterSwap', (event) => {
    if (!isPaginationNavigation(event.detail)) return;

    hideCenterLoader();
    unlockPaginationButtons();

    scrollToDocumentTop();

    const targetUrl = event.detail.pathInfo?.requestPath || event.detail.requestConfig?.path || event.detail.elt?.getAttribute('href');
    if (targetUrl && event.detail.elt?.getAttribute('hx-push-url') === 'true' && !event.detail.boosted && typeof window !== 'undefined' && window.history?.pushState) {
      try {
        if (window.location.href !== targetUrl && (window.location.pathname + window.location.search) !== targetUrl) {
          window.history.pushState({ path: targetUrl }, '', targetUrl);
        }
      } catch (_) {}
    }
  });

  document.addEventListener('htmx:afterSettle', (event) => {
    if (!isPaginationNavigation(event.detail)) return;
    hideCenterLoader();
    unlockPaginationButtons();
    scrollToDocumentTop();
  });

  const handleEnd = (event) => {
    if (!isPaginationNavigation(event.detail)) return;
    hideCenterLoader();
    unlockPaginationButtons();
  };

  document.addEventListener('htmx:afterRequest', handleEnd);
  document.addEventListener('htmx:responseError', handleEnd);
  document.addEventListener('htmx:sendError', handleEnd);
  document.addEventListener('htmx:timeout', handleEnd);
  document.addEventListener('htmx:swapError', handleEnd);
  document.addEventListener('htmx:abort', handleEnd);
  document.addEventListener('htmx:sendAbort', handleEnd);

  const resetAll = () => {
    const hadActivePagination = isPaginationLocked;
    unlockPaginationButtons();
    if (hadActivePagination) {
      hideCenterLoader();
    }
    scrollToDocumentTop();
    if (typeof window !== 'undefined' && typeof window.requestAnimationFrame === 'function') {
      window.requestAnimationFrame(() => window.requestAnimationFrame(scrollToDocumentTop));
    }
  };

  document.addEventListener('htmx:beforeHistorySave', resetAll);
  document.addEventListener('htmx:historyRestore', resetAll);
  if (typeof window !== 'undefined') {
    window.addEventListener('popstate', resetAll);
    window.addEventListener('pageshow', resetAll);
  }
};

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setupPaginationNavigation);
  } else {
    setupPaginationNavigation();
  }
}
