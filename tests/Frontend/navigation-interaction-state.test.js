import { beforeEach, describe, expect, it } from 'vitest';
import { resetNavigationInteractionState, setNavigationBusy } from '../../themes/default/assets/js/core/interaction-state.js';

describe('navigation interaction state', () => {
  beforeEach(() => {
    document.body.innerHTML = `
      <button id="sidebar-toggle" aria-expanded="true"></button>
      <div data-layout="sidebar" data-mobile-sidebar-open="true"></div>
      <main id="main-content" inert aria-busy="true"></main>
      <div id="notification-drawer" class="is-open" aria-hidden="false"></div>
      <div id="notification-drawer-backdrop" class="is-open" aria-hidden="false"></div>
      <div id="spotlight-backdrop" class="is-open" aria-hidden="false"></div>
      <div class="modal-backdrop is-open"></div>
      <div class="profile-mod-overlay is-open"></div>
      <div id="guest-nickname-modal" aria-hidden="false"></div>
      <div data-custom-select class="custom-select-container custom-select-open">
        <button data-select-trigger aria-expanded="true"></button>
        <div data-select-dropdown></div>
      </div>
    `;
    document.body.className = 'is-page-transitioning overflow-hidden has-custom-select-open';
    document.body.style.overflow = 'hidden';
    document.body.setAttribute('data-mobile-sidebar-open', 'true');
  });

  it('clears interaction blockers without committing navigation visibility', () => {
    resetNavigationInteractionState();

    expect(document.body.classList.contains('is-page-transitioning')).toBe(true);
    expect(document.body.classList.contains('overflow-hidden')).toBe(false);
    expect(document.body.style.overflow).toBe('');
    expect(document.body.hasAttribute('data-mobile-sidebar-open')).toBe(false);
    expect(document.getElementById('main-content').hasAttribute('inert')).toBe(true);
    expect(document.getElementById('main-content').hasAttribute('aria-busy')).toBe(true);
    expect(document.getElementById('notification-drawer-backdrop').hidden).toBe(true);
    expect(document.getElementById('spotlight-backdrop').hidden).toBe(true);
    expect(document.querySelector('.modal-backdrop').classList.contains('is-open')).toBe(false);
    expect(document.querySelector('.profile-mod-overlay').classList.contains('is-open')).toBe(false);
    expect(document.querySelector('[data-custom-select]').classList.contains('custom-select-open')).toBe(false);
    expect(document.getElementById('sidebar-toggle').getAttribute('aria-expanded')).toBe('false');
  });

  it('marks content busy without making it inert', () => {
    const main = document.getElementById('main-content');
    main.removeAttribute('aria-busy');

    setNavigationBusy();

    expect(main.getAttribute('aria-busy')).toBe('true');
    expect(main.hasAttribute('inert')).toBe(false);
  });
});
