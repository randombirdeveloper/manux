export function getStorageKey() {
  var tenantMeta = document.querySelector('meta[name="tenant-id"]');
  var tenantId = tenantMeta ? tenantMeta.getAttribute('content') : 'default';
  var theme = document.documentElement.getAttribute('data-theme') || 'default';
  return 'sidebar_state_' + tenantId + '_' + theme;
}

export function getStoredState() {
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

export function setStoredState(state) {
  try {
    localStorage.setItem(getStorageKey(), state);
  } catch (e) {}
  try {
    if (typeof document !== 'undefined') {
      document.cookie = 'sidebar_state=' + encodeURIComponent(state) + '; path=/; max-age=31536000; SameSite=Lax';
    }
  } catch (e) {}
}

export function updateAriaLabels(btn, state) {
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

export function updateNavInert(nav, isClosed) {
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

export function applyDesktopState(layoutEl, navEl, btnEl, state) {
  if (!layoutEl || !navEl) return;
  layoutEl.setAttribute('data-sidebar-state', state);
  navEl.setAttribute('data-sidebar-state', state);
  setStoredState(state);
  updateAriaLabels(btnEl, state);
  updateNavInert(navEl, state === 'closed');
}
