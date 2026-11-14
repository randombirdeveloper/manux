import { getStoredState, applyDesktopState } from './sidebar/SidebarStateStorage.js';
import { updateActiveLinks } from './sidebar/SidebarLinkMatcher.js';
import { trapFocus, openMobileDrawer, closeMobileDrawer } from './sidebar/SidebarMobileDrawer.js';
import { bindCategoryToggle } from './sidebar/SidebarCategoryToggle.js';

let globalListenersBound = false;

function bindToggleButtons(layoutEl, navEl, toggleBtn, closeBtn, backdropEl) {
  if (toggleBtn && !toggleBtn.__sidebarBound) {
    toggleBtn.__sidebarBound = true;
    toggleBtn.dataset.sidebarBound = 'true';
    toggleBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      var mobile = window.innerWidth <= 1023;
      var curLayout = document.querySelector('[data-layout="sidebar"]') || layoutEl;
      var curNav = document.getElementById('sidebar-nav') || navEl;
      if (mobile) {
        var isOpen = document.body.getAttribute('data-mobile-sidebar-open') === 'true';
        if (isOpen) {
          closeMobileDrawer();
        } else {
          openMobileDrawer();
        }
      } else if (curLayout && curNav) {
        var currentState = curNav.getAttribute('data-sidebar-state') || 'full';
        var nextState = currentState === 'full' ? 'icons' : (currentState === 'icons' ? 'closed' : 'full');
        applyDesktopState(curLayout, curNav, toggleBtn, nextState);
      }
    });
  }

  if (closeBtn && !closeBtn.__sidebarBound) {
    closeBtn.__sidebarBound = true;
    closeBtn.dataset.sidebarBound = 'true';
    closeBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      closeMobileDrawer();
    });
  }

  if (backdropEl && !backdropEl.__sidebarBound) {
    backdropEl.__sidebarBound = true;
    backdropEl.dataset.sidebarBound = 'true';
    backdropEl.addEventListener('click', function() {
      closeMobileDrawer();
    });
  }
}

function bindThemeCustomizerTrigger(navEl) {
  var trigger = navEl.querySelector('[data-sidebar-customizer-trigger]');
  if (!trigger || trigger.__sidebarBound) return;

  trigger.__sidebarBound = true;
  trigger.dataset.sidebarBound = 'true';
  trigger.addEventListener('click', function() {
    if (window.innerWidth <= 1023 && document.body.getAttribute('data-mobile-sidebar-open') === 'true') {
      closeMobileDrawer();
    }
  });
}

function bindGlobalListeners() {
  if (globalListenersBound) return;
  globalListenersBound = true;

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      var isMobileOpen = document.body.getAttribute('data-mobile-sidebar-open') === 'true';
      if (isMobileOpen) {
        closeMobileDrawer();
      }
    } else if (e.key === 'Tab') {
      var isMobileOpenTab = document.body.getAttribute('data-mobile-sidebar-open') === 'true';
      var activeNav = document.getElementById('sidebar-nav');
      if (isMobileOpenTab && activeNav) {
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

  document.body.addEventListener('htmx:after:settle', function() {
    updateActiveLinks();
  });

  document.body.addEventListener('htmx:after:request', function(evt) {
    var activeLayout = document.querySelector('[data-layout="sidebar"]');
    if (!activeLayout) return;
    var headers = evt.detail && evt.detail.ctx && evt.detail.ctx.response ? evt.detail.ctx.response.headers : null;
    var responseVersion = headers ? headers.get('X-Layout-Version') : null;
    var currentVersion = activeLayout.getAttribute('data-layout-version');
    if (responseVersion && currentVersion && responseVersion !== currentVersion) {
      window.location.reload();
    }
  });

  document.body.addEventListener('htmx:after:init', function() {
    updateActiveLinks();
  });

  window.addEventListener('pageshow', function() {
    var activeLayout = document.querySelector('[data-layout="sidebar"]');
    var activeNav = document.getElementById('sidebar-nav');
    var activeBtn = document.getElementById('sidebar-toggle');
    var mobile = window.innerWidth <= 1023;
    if (!mobile && activeLayout && activeNav) {
      var current = getStoredState();
      applyDesktopState(activeLayout, activeNav, activeBtn, current);
    }
    initSidebarNav();
  });
}

export function initSidebarNav(root = document) {
  var layoutEl = document.querySelector('[data-layout="sidebar"]');
  var navEl = document.getElementById('sidebar-nav');
  var toggleBtn = document.getElementById('sidebar-toggle');
  var backdropEl = document.getElementById('sidebar-backdrop');
  var closeBtn = document.getElementById('sidebar-drawer-close');

  if (!layoutEl || !navEl) return;

  var isMobile = window.innerWidth <= 1023;
  if (isMobile) {
    document.body.removeAttribute('data-mobile-sidebar-open');
    layoutEl.removeAttribute('data-mobile-sidebar-open');
  } else {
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
  bindToggleButtons(layoutEl, navEl, toggleBtn, closeBtn, backdropEl);
  bindThemeCustomizerTrigger(navEl);
  bindCategoryToggle();
  bindGlobalListeners();
}

export function resetSidebarNavForTesting() {
  globalListenersBound = false;
}
