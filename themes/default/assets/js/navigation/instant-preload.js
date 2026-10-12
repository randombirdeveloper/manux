const prefetchedUrls = new Set();
let hoverTimer = null;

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
  if (prefetchedUrls.has(urlStr)) return;
  prefetchedUrls.add(urlStr);

  const link = document.createElement('link');
  link.rel = 'prefetch';
  link.href = urlStr;
  link.as = 'document';
  document.head.appendChild(link);
};

export const initInstantPreload = () => {
  if (typeof window === 'undefined' || typeof document === 'undefined') return;
  if (window.__instantPreloadInitialized) return;
  window.__instantPreloadInitialized = true;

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
    }, 65);
  }, { passive: true });

  document.addEventListener('touchstart', (event) => {
    const anchor = event.target?.closest ? event.target.closest('a[href]') : null;
    if (anchor && isEligibleLink(anchor)) {
      prefetchUrl(anchor.href);
    }
  }, { passive: true });
};
