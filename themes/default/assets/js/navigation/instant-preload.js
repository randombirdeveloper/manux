const prefetchedUrls = new Set();
const HOVER_DELAY_MS = 120;
const NON_REUSABLE_CACHE_CONTROL = /no-store|no-cache|private/i;
let hoverTimer = null;
let activePrefetch = null;
let prefetchDisabled = false;

const abortPrefetch = () => {
  if (!activePrefetch) return;
  activePrefetch.abort();
  activePrefetch = null;
};

const isEligibleLink = (anchor) => {
  if (!anchor || !anchor.href) return false;
  if (anchor.target && anchor.target !== '_self') return false;
  if (anchor.hasAttribute('download') || anchor.hasAttribute('data-no-preload')) return false;

  const url = new URL(anchor.href, window.location.href);
  if (url.origin !== window.location.origin) return false;
  if (url.pathname === window.location.pathname && url.search === window.location.search) return false;

  const ignoredPrefixes = ['/api/', '/storage/', '/assets/', '/build/'];
  if (ignoredPrefixes.some(p => url.pathname.startsWith(p))) return false;

  const adminPrefix = window.__appConfig?.adminPrefix || 'admin';
  if (url.pathname === '/' + adminPrefix || url.pathname.startsWith('/' + adminPrefix + '/')) return false;

  const pathLower = url.pathname.toLowerCase();
  if (pathLower.includes('logout') || pathLower.includes('cikis') || pathLower.includes('abmelden')) return false;

  if (url.pathname.includes('%7B') || url.pathname.includes('{') || url.pathname.includes('}') || url.pathname.includes('%7D')) {
    return false;
  }

  if (document.documentElement.classList.contains('data-saver-high') || document.documentElement.classList.contains('data-saver-medium')) {
    return false;
  }

  if (navigator.connection?.saveData) return false;

  return true;
};

const prefetchUrl = (urlStr) => {
  if (prefetchDisabled || prefetchedUrls.has(urlStr) || typeof fetch !== 'function') return;
  prefetchedUrls.add(urlStr);

  abortPrefetch();
  const controller = new AbortController();
  activePrefetch = controller;

  fetch(urlStr, {
    headers: { 'HX-Request': 'true', 'HX-Boosted': 'true' },
    credentials: 'same-origin',
    priority: 'low',
    signal: controller.signal,
  })
    .then((response) => {
      if (NON_REUSABLE_CACHE_CONTROL.test(response.headers.get('Cache-Control') || '')) {
        prefetchDisabled = true;
      }
    })
    .catch(() => prefetchedUrls.delete(urlStr))
    .finally(() => {
      if (activePrefetch === controller) activePrefetch = null;
    });
};

export const initInstantPreload = () => {
  if (typeof window === 'undefined' || typeof document === 'undefined') return;
  if (window.__instantPreloadInitialized) return;
  window.__instantPreloadInitialized = true;

  document.addEventListener('htmx:beforeRequest', abortPrefetch);

  document.addEventListener('mouseover', (event) => {
    const anchor = event.target?.closest ? event.target.closest('a[href]') : null;
    if (!anchor || !isEligibleLink(anchor)) {
      if (hoverTimer) {
        clearTimeout(hoverTimer);
        hoverTimer = null;
      }
      return;
    }

    if (hoverTimer) clearTimeout(hoverTimer);
    hoverTimer = setTimeout(() => {
      prefetchUrl(anchor.href);
      hoverTimer = null;
    }, HOVER_DELAY_MS);
  }, { passive: true });

  document.addEventListener('touchstart', (event) => {
    const anchor = event.target?.closest ? event.target.closest('a[href]') : null;
    if (anchor && isEligibleLink(anchor)) {
      prefetchUrl(anchor.href);
    }
  }, { passive: true });
};
