let sidebarInitialized = false;

function getStorageKey() {
  var tenantMeta = document.querySelector('meta[name="tenant-id"]');
  var tenantId = tenantMeta ? tenantMeta.getAttribute('content') : 'default';
  var theme = document.documentElement.getAttribute('data-theme') || 'default';
  return 'sidebar_state_' + tenantId + '_' + theme;
}

function getStoredState() {
  try {
    var stored = localStorage.getItem(getStorageKey());
    if (stored === 'full' || stored === 'icons' || stored === 'closed') {
      return stored;
    }
  } catch (e) {}
  try {
    if (typeof document !== 'undefined' && document.cookie) {
      var match = document.cookie.match(/(?:^|;\s*)sidebar_state=([^;]+)/);
      if (match && (match[1] === 'full' || match[1] === 'icons' || match[1] === 'closed')) {
        return decodeURIComponent(match[1]);
      }
    }
  } catch (e) {}
  return 'full';
}

function setStoredState(state) {
  try {
    localStorage.setItem(getStorageKey(), state);
  } catch (e) {}
  try {
    if (typeof document !== 'undefined') {
      document.cookie = 'sidebar_state=' + encodeURIComponent(state) + '; path=/; max-age=31536000; SameSite=Lax';
    }
  } catch (e) {}
}

function updateAriaLabels(btn, state) {
  if (!btn) return;
  var fullText = btn.dataset.labelFull || '';
  var iconsText = btn.dataset.labelIcons || '';
  var closedText = btn.dataset.labelClosed || '';

  if (state === 'full') {
    btn.setAttribute('aria-label', fullText);
    btn.setAttribute('aria-expanded', 'true');
  } else if (state === 'icons') {
    btn.setAttribute('aria-label', iconsText);
    btn.setAttribute('aria-expanded', 'true');
  } else {
    btn.setAttribute('aria-label', closedText);
    btn.setAttribute('aria-expanded', 'false');
  }
}

function updateNavInert(nav, isClosed) {
  if (!nav) return;
  if (isClosed) {
    nav.setAttribute('aria-hidden', 'true');
    nav.querySelectorAll('a, button, input').forEach(function(el) {
      el.setAttribute('tabindex', '-1');
    });
  } else {
    nav.removeAttribute('aria-hidden');
    nav.querySelectorAll('a, button, input').forEach(function(el) {
      el.removeAttribute('tabindex');
    });
  }
}

function applyDesktopState(layoutEl, navEl, btnEl, state) {
  if (!layoutEl || !navEl) return;
  layoutEl.setAttribute('data-sidebar-state', state);
  navEl.setAttribute('data-sidebar-state', state);
  setStoredState(state);
  updateAriaLabels(btnEl, state);
  updateNavInert(navEl, state === 'closed');
}

function updateActiveLinks() {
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

function trapFocus(container, event) {
  var focusables = container.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])');
  if (focusables.length === 0) return;
  var first = focusables[0];
  var last = focusables[focusables.length - 1];

  if (event.shiftKey) {
    if (document.activeElement === first) {
      event.preventDefault();
      last.focus();
    }
  } else {
    if (document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  }
}

let globalListenersBound = false;

function openMobileDrawer() {
  var activeLayout = document.querySelector('[data-layout="sidebar"]');
  var activeNav = document.getElementById('sidebar-nav');
  var activeBtn = document.getElementById('sidebar-toggle');
  document.body.setAttribute('data-mobile-sidebar-open', 'true');
  if (activeLayout) activeLayout.setAttribute('data-mobile-sidebar-open', 'true');
  if (activeBtn) activeBtn.setAttribute('aria-expanded', 'true');

  var drawer = document.getElementById('notification-drawer');
  if (drawer && drawer.classList.contains('is-open')) {
    drawer.classList.remove('is-open');
  }

  var firstFocusable = activeNav ? activeNav.querySelector('a, button') : null;
  if (firstFocusable) firstFocusable.focus();
}

function closeMobileDrawer() {
  var activeLayout = document.querySelector('[data-layout="sidebar"]');
  var activeBtn = document.getElementById('sidebar-toggle');
  document.body.removeAttribute('data-mobile-sidebar-open');
  if (activeLayout) activeLayout.removeAttribute('data-mobile-sidebar-open');
  if (activeBtn) {
    activeBtn.setAttribute('aria-expanded', 'false');
    activeBtn.focus();
  }
}

export function initSidebarNav(root = document) {
  var layoutEl = document.querySelector('[data-layout="sidebar"]');
  var navEl = document.getElementById('sidebar-nav');
  var toggleBtn = document.getElementById('sidebar-toggle');
  var backdropEl = document.getElementById('sidebar-backdrop');
  var closeBtn = document.getElementById('sidebar-drawer-close');

  if (!layoutEl || !navEl) return;

  var isMobile = window.innerWidth <= 1023;
  if (!isMobile) {
    var savedState = getStoredState();
    applyDesktopState(layoutEl, navEl, toggleBtn, savedState);
  }

  if (typeof requestAnimationFrame === 'function') {
    requestAnimationFrame(function () {
      requestAnimationFrame(function () {
        layoutEl.classList.add('is-ready');
      });
    });
  } else {
    layoutEl.classList.add('is-ready');
  }

  updateActiveLinks();

  if (toggleBtn && !toggleBtn.dataset.sidebarBound) {
    toggleBtn.dataset.sidebarBound = 'true';
    toggleBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      var mobile = window.innerWidth <= 1023;
      if (mobile) {
        var isOpen = document.body.getAttribute('data-mobile-sidebar-open') === 'true';
        if (isOpen) {
          closeMobileDrawer();
        } else {
          openMobileDrawer();
        }
      } else {
        var currentState = navEl.getAttribute('data-sidebar-state') || 'full';
        var nextState = currentState === 'full' ? 'icons' : (currentState === 'icons' ? 'closed' : 'full');
        applyDesktopState(layoutEl, navEl, toggleBtn, nextState);
      }
    });
  }

  if (closeBtn && !closeBtn.dataset.sidebarBound) {
    closeBtn.dataset.sidebarBound = 'true';
    closeBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      closeMobileDrawer();
    });
  }

  if (backdropEl && !backdropEl.dataset.sidebarBound) {
    backdropEl.dataset.sidebarBound = 'true';
    backdropEl.addEventListener('click', function() {
      closeMobileDrawer();
    });
  }

  var catToggleBtn = document.getElementById('sidebar-categories-toggle');
  var catExtraWrap = document.getElementById('sidebar-extra-categories');
  if (catToggleBtn && catExtraWrap && !catToggleBtn.dataset.sidebarBound) {
    catToggleBtn.dataset.sidebarBound = 'true';
    catToggleBtn.addEventListener('click', function(e) {
      e.preventDefault();
      var isHidden = catExtraWrap.classList.contains('hidden');
      var labelMore = catToggleBtn.getAttribute('data-label-more') || '';
      var labelLess = catToggleBtn.getAttribute('data-label-less') || '';
      var textEl = catToggleBtn.querySelector('.sidebar-nav__more-text');
      var iconEl = catToggleBtn.querySelector('.sidebar-nav__more-icon');

      if (isHidden) {
        catExtraWrap.classList.remove('hidden');
        catToggleBtn.setAttribute('aria-expanded', 'true');
        if (textEl) textEl.textContent = labelLess;
        if (iconEl) {
          iconEl.classList.remove('fa-chevron-down');
          iconEl.classList.add('fa-chevron-up');
        }
      } else {
        catExtraWrap.classList.add('hidden');
        catToggleBtn.setAttribute('aria-expanded', 'false');
        if (textEl) textEl.textContent = labelMore;
        if (iconEl) {
          iconEl.classList.remove('fa-chevron-up');
          iconEl.classList.add('fa-chevron-down');
        }
      }
    });
  }

  if (!globalListenersBound) {
    globalListenersBound = true;

    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        var isMobileOpen = document.body.getAttribute('data-mobile-sidebar-open') === 'true';
        if (isMobileOpen) {
          closeMobileDrawer();
        }
      } else if (e.key === 'Tab') {
        var isMobileOpen = document.body.getAttribute('data-mobile-sidebar-open') === 'true';
        var activeNav = document.getElementById('sidebar-nav');
        if (isMobileOpen && activeNav) {
          trapFocus(activeNav, e);
        }
      }
    });

    window.addEventListener('resize', function() {
      var activeLayout = document.querySelector('[data-layout="sidebar"]');
      var activeNav = document.getElementById('sidebar-nav');
      var activeBtn = document.getElementById('sidebar-toggle');
      var mobile = window.innerWidth <= 1023;
      if (!mobile && activeLayout && activeNav) {
        document.body.removeAttribute('data-mobile-sidebar-open');
        activeLayout.removeAttribute('data-mobile-sidebar-open');
        var current = getStoredState();
        applyDesktopState(activeLayout, activeNav, activeBtn, current);
      }
    });

    document.body.addEventListener('htmx:afterSettle', function(evt) {
      updateActiveLinks();
      var activeLayout = document.querySelector('[data-layout="sidebar"]');
      if (!activeLayout) return;
      var responseVersion = evt.detail && evt.detail.xhr ? evt.detail.xhr.getResponseHeader('X-Layout-Version') : null;
      var currentVersion = activeLayout.getAttribute('data-layout-version');
      if (responseVersion && currentVersion && responseVersion !== currentVersion) {
        window.location.reload();
      }
    });

    document.body.addEventListener('htmx:load', function() {
      updateActiveLinks();
    });
  }
}

export function resetSidebarNavForTesting() {
  globalListenersBound = false;
}
