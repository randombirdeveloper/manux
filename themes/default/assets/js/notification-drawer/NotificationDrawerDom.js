export const getDrawer = () => document.getElementById('notification-drawer');
export const getBackdrop = () => document.getElementById('notification-drawer-backdrop');
export const getListContainer = () => document.getElementById('notification-drawer-items');
export const getBadge = () => document.getElementById('notification-drawer-count');

export const getCsrfToken = () => {
  return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
};

export const openDrawer = (onOpen) => {
  const drawer = getDrawer();
  const backdrop = getBackdrop();
  if (!drawer || !backdrop) return;

  drawer.classList.add('is-open');
  backdrop.classList.add('is-open');
  drawer.setAttribute('aria-hidden', 'false');
  backdrop.hidden = false;
  document.body.style.overflow = 'hidden';
  if (typeof onOpen === 'function') {
    onOpen();
  }
};

export const closeDrawer = () => {
  const drawer = getDrawer();
  const backdrop = getBackdrop();
  if (!drawer || !backdrop) return;

  drawer.classList.remove('is-open');
  backdrop.classList.remove('is-open');
  drawer.setAttribute('aria-hidden', 'true');
  document.body.style.overflow = '';
  setTimeout(() => {
    if (!drawer.classList.contains('is-open')) {
      backdrop.hidden = true;
    }
  }, 250);
};

export const updateHeaderIndicators = (unreadCount) => {
  const indicators = document.querySelectorAll('.notification-indicator');
  indicators.forEach((ind) => {
    ind.style.display = unreadCount > 0 ? '' : 'none';
  });
  const badge = getBadge();
  if (badge) {
    badge.textContent = String(unreadCount);
    badge.style.display = unreadCount > 0 ? '' : 'none';
  }
};
