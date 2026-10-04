export function updateActiveLinks() {
  var currentPath = window.location.pathname || '/';
  var normCurrentPath = (currentPath.replace(/\/+$/, '') || '/');
  var currentSearch = window.location.search || '';
  var currentSearchParams = new URLSearchParams(currentSearch);
  var currentHash = window.location.hash || '';
  var navEl = document.getElementById('sidebar-nav');
  var configuredThreadsPath = navEl ? (navEl.getAttribute('data-threads-path') || '') : '';

  var links = document.querySelectorAll('.sidebar-nav__link');
  links.forEach(function(link) {
    var href = link.getAttribute('href');
    if (!href) return;
    try {
      var url = new URL(href, window.location.origin);
      var linkPath = url.pathname || '/';
      var normLinkPath = (linkPath.replace(/\/+$/, '') || '/');
      var isActive = false;

      if (normLinkPath === '/') {
        isActive = normCurrentPath === '/';
      } else if (link.getAttribute('data-nav-key') === 'blog' && (
        normCurrentPath === normLinkPath ||
        normCurrentPath.indexOf(normLinkPath + '/') === 0
      )) {
        isActive = true;
      } else if (normLinkPath === normCurrentPath) {
        isActive = true;

        var linkParams = url.searchParams;
        var hasParams = false;
        var paramsMatch = true;

        linkParams.forEach(function(val, key) {
          hasParams = true;
          var currentVal = currentSearchParams.get(key);
          var isDefaultSort = link.getAttribute('data-default-sort') === 'true'
            || (configuredThreadsPath !== '' && normCurrentPath === configuredThreadsPath);
          if (key === 'sort' && currentVal === null && isDefaultSort) {
            currentVal = 'recent';
          }
          if (currentVal !== val) {
            paramsMatch = false;
          }
        });

        if (hasParams) {
          isActive = paramsMatch;
        } else if (configuredThreadsPath !== '' && normCurrentPath === configuredThreadsPath && currentSearchParams.has('sort') && currentSearchParams.get('sort') !== 'recent') {
          isActive = false;
        }

        if (isActive && url.hash) {
          isActive = currentHash === url.hash;
        } else if (isActive && !url.hash && currentHash) {
          var siblingHasHash = false;
          links.forEach(function(otherLink) {
            var otherHref = otherLink.getAttribute('href');
            if (otherHref && otherHref.indexOf(url.pathname + '#') === 0 && otherHref.indexOf(currentHash) !== -1) {
              siblingHasHash = true;
            }
          });
          if (siblingHasHash) {
            isActive = false;
          }
        }
      }

      if (isActive) {
        link.classList.add('sidebar-nav__link--active');
        link.setAttribute('aria-current', 'page');
      } else {
        link.classList.remove('sidebar-nav__link--active');
        link.removeAttribute('aria-current');
      }
    } catch (e) {}
  });
}
