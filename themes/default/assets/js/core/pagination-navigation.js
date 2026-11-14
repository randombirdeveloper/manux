const paginationSelector = '[data-pagination-nav="true"], [data-pagination-nav], [data-category-pagination="true"], [data-pagination-link="true"]';

export const isPaginationNavigation = (detail) => {
  const ctx = detail?.ctx;
  if (!ctx) return false;
  if (ctx.paginationNavigation === true) return true;
  const source = ctx.sourceElement;
  if (!source) return false;
  return Boolean(source.matches?.(paginationSelector) || source.closest?.(paginationSelector));
};

const markPaginationNavigation = (detail) => {
  if (detail?.ctx) detail.ctx.paginationNavigation = true;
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
  });
  isPaginationLocked = true;
};

export const unlockPaginationButtons = () => {
  if (currentlyLockedButtons && currentlyLockedButtons.length > 0) {
    currentlyLockedButtons.forEach((btn) => {
      btn.removeAttribute('aria-disabled');
      btn.classList.remove('is-disabled');
    });
    currentlyLockedButtons = [];
  }
  const region = typeof document !== 'undefined' ? document.getElementById('thread-list-region') : null;
  if (region && region.querySelectorAll) {
    region.querySelectorAll('[data-pagination-nav], [data-category-pagination], [data-pagination-link], .pagination a, .pagination-nav a').forEach((btn) => {
      btn.removeAttribute('aria-disabled');
      btn.classList.remove('is-disabled');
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

  document.addEventListener('htmx:before:request', (event) => {
    if (!isPaginationNavigation(event.detail)) return;

    markPaginationNavigation(event.detail);

    if (isPaginationLocked) {
      event.preventDefault();
      return;
    }

    showCenterLoader();
    lockPaginationButtons(event.detail.ctx.target);
  });

  document.addEventListener('htmx:after:swap', (event) => {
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

  document.addEventListener('htmx:finally:request', handleEnd);
  document.addEventListener('htmx:response:error', handleEnd);
  document.addEventListener('htmx:error', handleEnd);
  const resetAll = () => {
    const hadActivePagination = isPaginationLocked;
    unlockPaginationButtons();
    if (hadActivePagination) {
      hideCenterLoader();
    }
  };

  document.addEventListener('htmx:before:history:restore', resetAll);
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
