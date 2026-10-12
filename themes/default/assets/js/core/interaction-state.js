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
    body.classList.remove('overflow-hidden', 'has-custom-select-open', 'menu-open');
    body.style.removeProperty('overflow');
    body.removeAttribute('data-mobile-sidebar-open');
  }

  document.querySelectorAll('[data-layout="sidebar"][data-mobile-sidebar-open]').forEach((layout) => {
    layout.removeAttribute('data-mobile-sidebar-open');
  });

  document.querySelectorAll('[data-mobile-toggle], #sidebar-toggle').forEach((toggle) => {
    toggle.setAttribute('aria-expanded', 'false');
  });

  document.querySelectorAll('[data-dropdown].open, .dropdown.open, .dropdown.is-active').forEach((dropdown) => {
    dropdown.classList.remove('open', 'is-active');
  });

  document.querySelectorAll('.dropdown-menu.show').forEach((menu) => {
    menu.classList.remove('show');
  });

  document.querySelectorAll('.dropdown-toggle[aria-expanded="true"], [data-dropdown-toggle][aria-expanded="true"]').forEach((t) => {
    t.setAttribute('aria-expanded', 'false');
  });

  const mobileMenu = document.getElementById('mobile-nav-menu');
  if (mobileMenu) {
    mobileMenu.classList.add('hidden');
  }
  const mobileToggle = document.getElementById('mobile-menu-toggle');
  if (mobileToggle) {
    mobileToggle.setAttribute('aria-expanded', 'false');
  }

  const mobileSearch = document.getElementById('mobile-search-bar');
  if (mobileSearch) {
    mobileSearch.classList.add('hidden');
  }
  const mobileSearchToggle = document.getElementById('mobile-search-toggle');
  if (mobileSearchToggle) {
    mobileSearchToggle.setAttribute('aria-expanded', 'false');
  }

  document.querySelectorAll('.modal:not(.hidden)').forEach((modal) => {
    modal.classList.add('hidden');
    modal.classList.remove('open', 'is-open');
    modal.setAttribute('aria-hidden', 'true');
  });

  document.querySelectorAll('.modal-backdrop.is-open, .profile-mod-overlay.is-open, .profile-mod-modal.is-open').forEach((overlay) => {
    closeElement(overlay);
  });

  const sidebarBackdrop = document.getElementById('sidebar-backdrop');
  if (sidebarBackdrop) {
    closeElement(sidebarBackdrop);
  }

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

};

export const setNavigationBusy = () => {
  if (typeof document === 'undefined') return;
  const main = document.getElementById('main-content');
  if (main) {
    main.setAttribute('aria-busy', 'true');
    main.removeAttribute('inert');
  }
};

if (typeof window !== 'undefined') {
  window.resetNavigationInteractionState = resetNavigationInteractionState;
  window.setNavigationBusy = setNavigationBusy;
}
