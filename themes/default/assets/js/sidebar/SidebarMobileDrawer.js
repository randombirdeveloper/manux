export function trapFocus(container, event) {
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

export function openMobileDrawer() {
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

export function closeMobileDrawer() {
  var activeLayout = document.querySelector('[data-layout="sidebar"]');
  var activeBtn = document.getElementById('sidebar-toggle');
  document.body.removeAttribute('data-mobile-sidebar-open');
  if (activeLayout) activeLayout.removeAttribute('data-mobile-sidebar-open');
  if (activeBtn) {
    activeBtn.setAttribute('aria-expanded', 'false');
    activeBtn.focus();
  }
}
