import { closeAllCustomSelects } from './custom-select.js';

const closeElement = (element, hidden = false) => {
  if (!element) return;
  element.classList.remove('is-open', 'open');
  element.setAttribute('aria-hidden', 'true');
  if (hidden) {
    element.hidden = true;
  }
};

export const resetNavigationInteractionState = () => {
  if (typeof document === 'undefined') return;

  const body = document.body;
  if (body) {
    body.classList.remove('is-page-transitioning', 'overflow-hidden', 'has-custom-select-open');
    body.style.removeProperty('overflow');
    body.removeAttribute('data-mobile-sidebar-open');
  }

  document.querySelectorAll('[data-layout="sidebar"][data-mobile-sidebar-open]').forEach((layout) => {
    layout.removeAttribute('data-mobile-sidebar-open');
  });

  document.querySelectorAll('[data-mobile-toggle], #sidebar-toggle').forEach((toggle) => {
    toggle.setAttribute('aria-expanded', 'false');
  });

  document.querySelectorAll('[data-dropdown].open, .dropdown.open').forEach((dropdown) => {
    dropdown.classList.remove('open');
  });

  document.querySelectorAll('.modal:not(.hidden)').forEach((modal) => {
    modal.classList.add('hidden');
    modal.classList.remove('open', 'is-open');
    modal.setAttribute('aria-hidden', 'true');
  });

  document.querySelectorAll('.modal-backdrop.is-open, .profile-mod-overlay.is-open, .profile-mod-modal.is-open').forEach((overlay) => {
    closeElement(overlay);
  });

  closeElement(document.getElementById('notification-drawer'));
  closeElement(document.getElementById('notification-drawer-backdrop'), true);
  closeElement(document.getElementById('spotlight-backdrop'), true);

  const guestModal = document.getElementById('guest-nickname-modal');
  if (guestModal) {
    guestModal.classList.add('hidden');
    guestModal.setAttribute('aria-hidden', 'true');
  }

  const hoverCard = document.getElementById('user-hover-card');
  if (hoverCard) {
    if (hoverCard.open && typeof hoverCard.close === 'function') {
      hoverCard.close();
    }
    hoverCard.hidden = true;
    hoverCard.setAttribute('aria-hidden', 'true');
  }

  closeAllCustomSelects();

  const main = document.getElementById('main-content');
  if (main) {
    main.removeAttribute('aria-busy');
    main.removeAttribute('inert');
  }
};

export const setNavigationBusy = () => {
  if (typeof document === 'undefined') return;
  const main = document.getElementById('main-content');
  if (main) {
    main.setAttribute('aria-busy', 'true');
    main.removeAttribute('inert');
  }
};
