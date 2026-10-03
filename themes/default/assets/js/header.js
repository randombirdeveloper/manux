import { initSidebarNav } from './sidebar-nav.js';
import { resolveActiveLink } from './navigation/active-link-resolver.js';
import { initThemeModeToggle } from './theme/theme-mode-toggle.js';

let globalListenersBound = false;

function closeAllDropdowns() {
  document.querySelectorAll('.dropdown.is-active, .dropdown-menu.show').forEach(function(dd) {
    if (dd.classList.contains('dropdown')) {
      dd.classList.remove('is-active');
    }
    if (dd.classList.contains('dropdown-menu')) {
      dd.classList.remove('show');
    }
    var m = dd.querySelector ? dd.querySelector('.dropdown-menu') : null;
    if (m) m.classList.remove('show');
    var t = dd.querySelector ? dd.querySelector('.dropdown-toggle') : null;
    if (t) t.setAttribute('aria-expanded', 'false');
  });
  document.querySelectorAll('.dropdown-toggle[aria-expanded="true"], [data-dropdown-toggle][aria-expanded="true"]').forEach(function(t) {
    t.setAttribute('aria-expanded', 'false');
  });
}

function isEditingText(target) {
  if (!target) return false;
  var tag = target.tagName ? target.tagName.toLowerCase() : '';
  return tag === 'input' || tag === 'textarea' || tag === 'select' || target.isContentEditable;
}

export function initHeader(root = document) {
  if (typeof document === 'undefined') return;

  initSidebarNav(root);
  initThemeModeToggle(root);
  var navLinks = (root || document).querySelectorAll('.site-header__nav-link, .mobile-nav-link');
  if (navLinks.length > 0) {
    resolveActiveLink(navLinks);
  }

  var btn = root.querySelector ? root.querySelector('#mobile-menu-toggle') : document.getElementById('mobile-menu-toggle');
  var menu = root.querySelector ? root.querySelector('#mobile-nav-menu') : document.getElementById('mobile-nav-menu');

  if (btn && menu && !btn.dataset.headerBound) {
    btn.dataset.headerBound = 'true';
    var focusableSelectors = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

    function openMenu() {
      menu.classList.remove('hidden');
      btn.setAttribute('aria-expanded', 'true');
      document.body.classList.add('menu-open');
      var focusable = menu.querySelectorAll(focusableSelectors);
      if (focusable.length > 0) {
        focusable[0].focus();
      }
    }

    function closeMenu() {
      if (!menu.classList.contains('hidden')) {
        menu.classList.add('hidden');
        btn.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('menu-open');
        btn.focus();
      }
    }

    btn.addEventListener('click', function(e) {
      e.stopPropagation();
      if (menu.classList.contains('hidden')) {
        openMenu();
      } else {
        closeMenu();
      }
    });
  }

  var searchToggle = root.querySelector ? root.querySelector('#mobile-search-toggle') : document.getElementById('mobile-search-toggle');
  var searchBar = root.querySelector ? root.querySelector('#mobile-search-bar') : document.getElementById('mobile-search-bar');
  var searchClose = root.querySelector ? root.querySelector('#mobile-search-close') : document.getElementById('mobile-search-close');
  var searchInput = root.querySelector ? root.querySelector('#mobile-search-input') : document.getElementById('mobile-search-input');

  if (searchToggle && searchBar && !searchToggle.dataset.headerBound) {
    searchToggle.dataset.headerBound = 'true';

    function openSearchBar() {
      searchBar.classList.remove('hidden');
      searchToggle.setAttribute('aria-expanded', 'true');
      if (searchInput) {
        searchInput.focus();
      }
    }

    function closeSearchBar() {
      if (!searchBar.classList.contains('hidden')) {
        searchBar.classList.add('hidden');
        searchToggle.setAttribute('aria-expanded', 'false');
        searchToggle.focus();
      }
    }

    searchToggle.addEventListener('click', function(e) {
      e.stopPropagation();
      if (searchBar.classList.contains('hidden')) {
        openSearchBar();
      } else {
        closeSearchBar();
      }
    });

    if (searchClose && !searchClose.dataset.headerBound) {
      searchClose.dataset.headerBound = 'true';
      searchClose.addEventListener('click', function(e) {
        e.stopPropagation();
        closeSearchBar();
      });
    }
  }

  var dropdownToggles = (root || document).querySelectorAll('.dropdown-toggle, [data-dropdown-toggle]');
  dropdownToggles.forEach(function(toggle) {
    if (toggle.dataset.headerBound) return;
    toggle.dataset.headerBound = 'true';

    toggle.addEventListener('click', function(e) {
      e.stopPropagation();
      var parent = toggle.closest('.dropdown');
      if (!parent) return;
      var isExpanded = parent.classList.contains('is-active');
      closeAllDropdowns();
      if (!isExpanded) {
        parent.classList.add('is-active');
        var menuEl = parent.querySelector('.dropdown-menu');
        if (menuEl) menuEl.classList.add('show');
        toggle.setAttribute('aria-expanded', 'true');
      }
    });
  });

  var searchInputs = (root || document).querySelectorAll('#global-search-input, [data-debounce-search], input[name="q"]');
  searchInputs.forEach(function(input) {
    if (input.dataset.headerBound) return;
    input.dataset.headerBound = 'true';

    var timer = null;
    input.addEventListener('input', function(e) {
      clearTimeout(timer);
      var query = e.target.value;
      timer = setTimeout(function() {
        input.dispatchEvent(new CustomEvent('debounced-search', { detail: { query: query } }));
      }, 300);
    });
  });

  var widgets = (root || document).querySelectorAll('.sidebar-widget[data-widget-id]');
  widgets.forEach(function(widget) {
    var widgetId = widget.getAttribute('data-widget-id');
    if (widgetId) {
      try {
        if (localStorage.getItem('sidebar_widget_' + widgetId) === 'collapsed') {
          widget.classList.add('is-collapsed');
        }
      } catch (e) {}
    }
  });

  var langButtons = (root || document).querySelectorAll('.language-selection-btn');
  langButtons.forEach(function(btnEl) {
    if (btnEl.dataset.headerBound) return;
    btnEl.dataset.headerBound = 'true';

    btnEl.addEventListener('click', function() {
      if (window.location.hash) {
        var href = btnEl.getAttribute('href');
        if (href && href.indexOf('#') === -1) {
          btnEl.setAttribute('href', href + window.location.hash);
        }
      }
    });
  });
  updateHeaderNavLayout(root);

  if (!globalListenersBound && typeof document !== 'undefined') {
    globalListenersBound = true;

    document.addEventListener('click', function(e) {
      var m = document.getElementById('mobile-nav-menu');
      var b = document.getElementById('mobile-menu-toggle');
      if (m && !m.classList.contains('hidden') && !m.contains(e.target) && (!b || !b.contains(e.target))) {
        m.classList.add('hidden');
        if (b) {
          b.setAttribute('aria-expanded', 'false');
          document.body.classList.remove('menu-open');
        }
      }

      var toggle = e.target.closest('.dropdown-toggle, [data-dropdown-toggle]');
      if (toggle && !toggle.dataset.headerBound) {
        var parent = toggle.closest('.dropdown');
        if (parent) {
          var isExpanded = parent.classList.contains('is-active');
          closeAllDropdowns();
          if (!isExpanded) {
            parent.classList.add('is-active');
            var menuEl = parent.querySelector('.dropdown-menu');
            if (menuEl) menuEl.classList.add('show');
            toggle.setAttribute('aria-expanded', 'true');
          }
          return;
        }
      }

      if (!e.target.closest('.dropdown') || e.target.closest('.dropdown a, .dropdown-item, [data-dropdown-close]')) {
        closeAllDropdowns();
      }

      var trigger = e.target.closest('.sidebar-widget__header, [data-widget-toggle]');
      if (trigger) {
        var widget = trigger.closest('.sidebar-widget');
        if (widget) {
          var isCollapsed = widget.classList.toggle('is-collapsed');
          var widgetId = widget.getAttribute('data-widget-id');
          if (widgetId) {
            try {
              localStorage.setItem('sidebar_widget_' + widgetId, isCollapsed ? 'collapsed' : 'open');
            } catch (err) {}
          }
        }
      }
    });

    document.addEventListener('keydown', function(e) {
      var m = document.getElementById('mobile-nav-menu');
      var b = document.getElementById('mobile-menu-toggle');
      if (m && !m.classList.contains('hidden')) {
        if (e.key === 'Escape') {
          m.classList.add('hidden');
          if (b) {
            b.setAttribute('aria-expanded', 'false');
            document.body.classList.remove('menu-open');
            b.focus();
          }
          return;
        }
      }

      var sb = document.getElementById('mobile-search-bar');
      var st = document.getElementById('mobile-search-toggle');
      if (sb && !sb.classList.contains('hidden') && e.key === 'Escape') {
        sb.classList.add('hidden');
        if (st) {
          st.setAttribute('aria-expanded', 'false');
          st.focus();
        }
      }

      if (e.key === 'Escape') {
        closeAllDropdowns();
      }

      if ((e.key === '/' && !isEditingText(e.target)) || ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k')) {
        var searchInputEl = document.getElementById('global-search-input');
        if (searchInputEl) {
          e.preventDefault();
          searchInputEl.focus();
          searchInputEl.select();
        }
      }
    });

    window.addEventListener('resize', function() {
      updateHeaderNavLayout(document);

      var header = document.getElementById('site-header');
      var isCompact = header && header.classList.contains('site-header--compact-nav');

      if (window.innerWidth >= 1200 && !isCompact) {
        var m = document.getElementById('mobile-nav-menu');
        var b = document.getElementById('mobile-menu-toggle');
        if (m && !m.classList.contains('hidden')) {
          m.classList.add('hidden');
          if (b) b.setAttribute('aria-expanded', 'false');
          document.body.classList.remove('menu-open');
        }

        var sb = document.getElementById('mobile-search-bar');
        var st = document.getElementById('mobile-search-toggle');
        if (sb && !sb.classList.contains('hidden')) {
          sb.classList.add('hidden');
          if (st) st.setAttribute('aria-expanded', 'false');
        }
      }
    });
  }
}

var headerNaturalNavWidth = 0;

export function updateHeaderNavLayout(root = document) {
  var header = root.querySelector ? root.querySelector('#site-header') : document.getElementById('site-header');
  if (!header) return;
  var inner = header.querySelector('.site-header__inner');
  var nav = header.querySelector('.site-header__nav');
  var brand = header.querySelector('.site-header__brand');
  var utilities = header.querySelector('.site-header__utilities');
  var search = header.querySelector('.site-header__search');
  if (!inner || !nav) return;

  var isUnder1200 = (typeof window !== 'undefined' ? window.innerWidth : 1200) < 1200;
  if (isUnder1200) {
    header.classList.add('site-header--compact-nav');
    return;
  }

  if (nav.offsetWidth > 0 && !header.classList.contains('site-header--compact-nav')) {
    headerNaturalNavWidth = Math.max(headerNaturalNavWidth, nav.scrollWidth);
  }

  var brandWidth = brand ? brand.offsetWidth : 0;
  var utilsWidth = utilities ? utilities.offsetWidth : 0;
  var minSearchWidth = search ? 180 : 0;
  var gapSum = 48;

  var requiredWidth = brandWidth + minSearchWidth + (headerNaturalNavWidth || 320) + utilsWidth + gapSum;
  var availableWidth = inner.clientWidth;

  var shouldBeCompact = availableWidth > 0 && availableWidth < requiredWidth;
  header.classList.toggle('site-header--compact-nav', shouldBeCompact);
}

if (typeof window !== 'undefined') {
  window.initHeader = initHeader;
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
      initHeader();
    });
  } else {
    initHeader();
  }

  document.addEventListener('htmx:load', function(e) {
    initHeader(e.target instanceof Element ? e.target : document);
  });

  document.addEventListener('htmx:afterSettle', function(e) {
    initHeader(e.target instanceof Element ? e.target : document);
  });

  document.addEventListener('htmx:historyRestore', function() {
    initHeader();
  });

  window.addEventListener('popstate', function() {
    initHeader();
  });
}
