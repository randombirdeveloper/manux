export function normalizePath(path) {
  if (!path || typeof path !== 'string') return '/';
  var clean = path.split('?')[0].split('#')[0];
  clean = clean.replace(/^(?:\/(?:tr|en|de|fr|es|it))(?=\/|$)/, '');
  clean = clean.replace(/\/+/g, '/').replace(/\/+$/, '');
  return clean === '' ? '/' : clean;
}

export function isRouteOrPathMatch(itemRoute, itemPath, currentRoute, normCurrentPath) {
  if (itemRoute && currentRoute) {
    if (itemRoute === 'forum.index' || itemRoute === 'home') {
      return currentRoute === itemRoute || currentRoute === 'forum.index';
    }
    var routePrefix = itemRoute.replace(/\.index$/, '');
    return currentRoute === itemRoute || currentRoute.startsWith(routePrefix + '.');
  }

  var normItem = normalizePath(itemPath);
  if (normItem === '/') {
    return normCurrentPath === '/';
  }
  return normCurrentPath === normItem || normCurrentPath.startsWith(normItem + '/');
}

export function resolveActiveLink(links, currentPath, currentRoute) {
  if (typeof window === 'undefined' && currentPath === undefined) return null;

  var cPath = currentPath !== undefined ? currentPath : (typeof window !== 'undefined' ? window.location.pathname : '/');
  var normCurrentPath = normalizePath(cPath);

  var cRoute = currentRoute;
  if (cRoute === undefined && typeof document !== 'undefined') {
    var meta = document.querySelector('meta[name="current-route"]');
    cRoute = meta ? (meta.getAttribute('content') || '') : (document.body ? (document.body.dataset.route || '') : '');
  }
  cRoute = cRoute || '';

  var elements = links;
  if (!elements && typeof document !== 'undefined') {
    elements = document.querySelectorAll('[data-nav-route], [data-nav-path], .site-header__nav-link, .mobile-nav-link');
  }
  if (!elements) return null;

  var activeEl = null;
  var matchedElements = [];
  var linkArray = Array.from(elements);

  linkArray.forEach(function(el) {
    var itemRoute = el.getAttribute('data-nav-route') || '';
    var itemPath = el.getAttribute('data-nav-path') || el.getAttribute('href') || '';
    var matched = isRouteOrPathMatch(itemRoute, itemPath, cRoute, normCurrentPath);

    if (matched) {
      matchedElements.push(el);
    }
  });

  linkArray.forEach(function(el) {
    var isCurrent = matchedElements.includes(el);
    if (el.classList.contains('site-header__nav-link')) {
      el.classList.toggle('site-header__nav-link--active', isCurrent);
    }
    if (el.classList.contains('mobile-nav-link')) {
      el.classList.toggle('mobile-nav-link--active', isCurrent);
    }
    el.classList.toggle('active', isCurrent);

    if (isCurrent) {
      el.setAttribute('aria-current', 'page');
      if (!activeEl) activeEl = el;
    } else {
      el.removeAttribute('aria-current');
    }

    var icon = el.querySelector('i');
    if (icon) {
      if (isCurrent) {
        icon.classList.remove('text-dim');
        icon.classList.add('text-primary');
      } else {
        icon.classList.remove('text-primary');
        icon.classList.add('text-dim');
      }
    }
  });

  return activeEl;
}
