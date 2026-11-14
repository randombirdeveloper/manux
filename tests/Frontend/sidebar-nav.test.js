import { describe, it, expect, beforeEach, beforeAll, vi, afterEach } from 'vitest';
import { initSidebarNav, resetSidebarNavForTesting } from '../../themes/default/assets/js/sidebar-nav.js';
import { route, routePath } from './routes.js';

describe('Sidebar Navigation Component', () => {
  let storageStore = new Map();

  beforeAll(() => {
    const mockStorage = {
      getItem: vi.fn((key) => (storageStore.has(key) ? storageStore.get(key) : null)),
      setItem: vi.fn((key, value) => { storageStore.set(key, String(value)); }),
      removeItem: vi.fn((key) => { storageStore.delete(key); }),
      clear: vi.fn(() => { storageStore.clear(); }),
      key: vi.fn((index) => Array.from(storageStore.keys())[index] || null),
      get length() {
        return storageStore.size;
      },
    };
    Object.defineProperty(window, 'localStorage', { value: mockStorage, configurable: true, writable: true });
    Object.defineProperty(global, 'localStorage', { value: mockStorage, configurable: true, writable: true });
  });

  beforeEach(() => {
    storageStore.clear();
    document.cookie = 'sidebar_state=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
    const mockStorage = {
      getItem: vi.fn((key) => (storageStore.has(key) ? storageStore.get(key) : null)),
      setItem: vi.fn((key, value) => { storageStore.set(key, String(value)); }),
      removeItem: vi.fn((key) => { storageStore.delete(key); }),
      clear: vi.fn(() => { storageStore.clear(); }),
      key: vi.fn((index) => Array.from(storageStore.keys())[index] || null),
      get length() {
        return storageStore.size;
      },
    };
    Object.defineProperty(window, 'localStorage', { value: mockStorage, configurable: true, writable: true });
    Object.defineProperty(global, 'localStorage', { value: mockStorage, configurable: true, writable: true });
    Object.defineProperty(window, 'innerWidth', { writable: true, configurable: true, value: 1200 });

    document.documentElement.setAttribute('data-theme', 'dark');
    document.body.innerHTML = `
      <meta name="tenant-id" content="tenant-123" />
      <div id="app-layout" data-layout="sidebar" data-layout-version="1" data-sidebar-state="full">
        <header class="header-compact">
          <button id="sidebar-toggle" aria-expanded="true" aria-label="Collapse to icon strip"
            data-label-full="Collapse to icon strip"
            data-label-icons="Hide menu"
            data-label-closed="Show menu">
            Toggle
          </button>
        </header>

        <nav id="sidebar-nav" class="sidebar-nav" data-sidebar-state="full">
          <button id="sidebar-drawer-close" aria-label="Close menu">Close</button>
          <ul class="sidebar-nav__list">
            <li class="sidebar-nav__item">
              <a href="/" class="sidebar-nav__link">Home</a>
            </li>
            <li class="sidebar-nav__item">
              <a href="/topics" class="sidebar-nav__link">Topics</a>
            </li>
          </ul>
          <button type="button" data-theme-customizer-toggle data-sidebar-customizer-trigger>Theme editor</button>
        </nav>

        <div id="sidebar-backdrop" class="sidebar-backdrop"></div>
        <main id="main-content">Content</main>
      </div>
    `;
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it('initializes in desktop mode with full state and correct accessibility attributes', () => {
    initSidebarNav();
    const layout = document.getElementById('app-layout');
    const nav = document.getElementById('sidebar-nav');
    const toggle = document.getElementById('sidebar-toggle');

    expect(layout.getAttribute('data-sidebar-state')).toBe('full');
    expect(nav.getAttribute('data-sidebar-state')).toBe('full');
    expect(toggle.getAttribute('aria-expanded')).toBe('true');
    expect(toggle.getAttribute('aria-label')).toBe('Collapse to icon strip');
    expect(nav.hasAttribute('aria-hidden')).toBe(false);
  });

  it('cycles through states on desktop click: full -> icons -> closed -> full', () => {
    initSidebarNav();
    const layout = document.getElementById('app-layout');
    const nav = document.getElementById('sidebar-nav');
    const toggle = document.getElementById('sidebar-toggle');

    toggle.click();
    expect(layout.getAttribute('data-sidebar-state')).toBe('icons');
    expect(nav.getAttribute('data-sidebar-state')).toBe('icons');
    expect(toggle.getAttribute('aria-label')).toBe('Hide menu');
    expect(toggle.getAttribute('aria-expanded')).toBe('true');
    expect(storageStore.get('sidebar_state_tenant-123_dark')).toBe('icons');

    toggle.click();
    expect(layout.getAttribute('data-sidebar-state')).toBe('closed');
    expect(nav.getAttribute('data-sidebar-state')).toBe('closed');
    expect(toggle.getAttribute('aria-label')).toBe('Show menu');
    expect(toggle.getAttribute('aria-expanded')).toBe('false');
    expect(nav.getAttribute('aria-hidden')).toBe('true');
    expect(storageStore.get('sidebar_state_tenant-123_dark')).toBe('closed');

    toggle.click();
    expect(layout.getAttribute('data-sidebar-state')).toBe('full');
    expect(nav.getAttribute('data-sidebar-state')).toBe('full');
    expect(toggle.getAttribute('aria-label')).toBe('Collapse to icon strip');
    expect(toggle.getAttribute('aria-expanded')).toBe('true');
    expect(nav.hasAttribute('aria-hidden')).toBe(false);
    expect(storageStore.get('sidebar_state_tenant-123_dark')).toBe('full');
  });

  it('opens and closes mobile off-canvas drawer via toggle, close button and backdrop', () => {
    Object.defineProperty(window, 'innerWidth', { writable: true, configurable: true, value: 768 });
    initSidebarNav();

    const toggle = document.getElementById('sidebar-toggle');
    const closeBtn = document.getElementById('sidebar-drawer-close');
    const backdrop = document.getElementById('sidebar-backdrop');
    const layout = document.getElementById('app-layout');

    toggle.click();
    expect(document.body.getAttribute('data-mobile-sidebar-open')).toBe('true');
    expect(layout.getAttribute('data-mobile-sidebar-open')).toBe('true');
    expect(toggle.getAttribute('aria-expanded')).toBe('true');

    closeBtn.click();
    expect(document.body.hasAttribute('data-mobile-sidebar-open')).toBe(false);
    expect(layout.hasAttribute('data-mobile-sidebar-open')).toBe(false);
    expect(toggle.getAttribute('aria-expanded')).toBe('false');

    toggle.click();
    expect(document.body.getAttribute('data-mobile-sidebar-open')).toBe('true');

    backdrop.click();
    expect(document.body.hasAttribute('data-mobile-sidebar-open')).toBe(false);
    expect(layout.hasAttribute('data-mobile-sidebar-open')).toBe(false);
  });

  it('closes the mobile drawer before opening the theme customizer', () => {
    Object.defineProperty(window, 'innerWidth', { writable: true, configurable: true, value: 768 });
    initSidebarNav();

    const toggle = document.getElementById('sidebar-toggle');
    const customizerTrigger = document.querySelector('[data-sidebar-customizer-trigger]');

    toggle.click();
    expect(document.body.getAttribute('data-mobile-sidebar-open')).toBe('true');

    customizerTrigger.click();
    expect(document.body.hasAttribute('data-mobile-sidebar-open')).toBe(false);
    expect(document.getElementById('app-layout').hasAttribute('data-mobile-sidebar-open')).toBe(false);
    expect(toggle.getAttribute('aria-expanded')).toBe('false');
  });

  it('closes mobile drawer when Escape key is pressed', () => {
    Object.defineProperty(window, 'innerWidth', { writable: true, configurable: true, value: 768 });
    initSidebarNav();

    const toggle = document.getElementById('sidebar-toggle');
    toggle.click();
    expect(document.body.getAttribute('data-mobile-sidebar-open')).toBe('true');

    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }));
    expect(document.body.hasAttribute('data-mobile-sidebar-open')).toBe(false);
  });

  it('reloads page after an HTMX request if X-Layout-Version header changes', () => {
    initSidebarNav();
    const originalReload = window.location.reload;
    const reloadMock = vi.fn();
    delete window.location;
    window.location = { reload: reloadMock, pathname: '/' };

    const event = new CustomEvent('htmx:after:request', {
      detail: {
        ctx: { response: { headers: new Headers({ 'X-Layout-Version': '2' }) } }
      }
    });

    document.body.dispatchEvent(event);
    expect(reloadMock).toHaveBeenCalledTimes(1);

    window.location = { reload: originalReload, pathname: '/' };
  });

  it('activates exactly one link between Recent and Popular based on sort query param', () => {
    const originalLocation = window.location;
    const list = document.querySelector('.sidebar-nav__list');
    list.innerHTML = `
      <li class="sidebar-nav__item"><a href="${routePath('forum.index')}" class="sidebar-nav__link">Home</a></li>
      <li class="sidebar-nav__item"><a href="${routePath('threads.index')}?sort=recent" id="link-recent" class="sidebar-nav__link" data-default-sort="true">Recent</a></li>
      <li class="sidebar-nav__item"><a href="${routePath('threads.index')}?sort=popular" id="link-popular" class="sidebar-nav__link">Popular</a></li>
    `;

    delete window.location;
    window.location = new URL(route('threads.index') + '?sort=recent');
    initSidebarNav();

    const recentLink = document.getElementById('link-recent');
    const popularLink = document.getElementById('link-popular');

    expect(recentLink.classList.contains('sidebar-nav__link--active')).toBe(true);
    expect(recentLink.getAttribute('aria-current')).toBe('page');
    expect(popularLink.classList.contains('sidebar-nav__link--active')).toBe(false);
    expect(popularLink.hasAttribute('aria-current')).toBe(false);

    window.location = new URL(route('threads.index') + '?sort=popular');
    document.body.dispatchEvent(new CustomEvent('htmx:after:init'));

    expect(recentLink.classList.contains('sidebar-nav__link--active')).toBe(false);
    expect(popularLink.classList.contains('sidebar-nav__link--active')).toBe(true);

    window.location = new URL(route('threads.index'));
    document.body.dispatchEvent(new CustomEvent('htmx:after:init'));

    expect(recentLink.classList.contains('sidebar-nav__link--active')).toBe(true);
    expect(popularLink.classList.contains('sidebar-nav__link--active')).toBe(false);

    window.location = originalLocation;
  });

  it('activates localized route paths without hardcoded /threads dependency', () => {
    const originalLocation = window.location;
    const nav = document.getElementById('sidebar-nav');
    nav.setAttribute('data-threads-path', '/konular');

    const list = document.querySelector('.sidebar-nav__list');
    list.innerHTML = `
      <li class="sidebar-nav__item"><a href="/" class="sidebar-nav__link">Home</a></li>
      <li class="sidebar-nav__item"><a href="/konular?sort=recent" id="link-recent-tr" class="sidebar-nav__link" data-default-sort="true">Recent</a></li>
      <li class="sidebar-nav__item"><a href="/konular?sort=popular" id="link-popular-tr" class="sidebar-nav__link">Popular</a></li>
    `;

    delete window.location;
    window.location = new URL('http://localhost:8080/konular?sort=recent');
    initSidebarNav();

    const recentLink = document.getElementById('link-recent-tr');
    const popularLink = document.getElementById('link-popular-tr');

    expect(recentLink.classList.contains('sidebar-nav__link--active')).toBe(true);
    expect(popularLink.classList.contains('sidebar-nav__link--active')).toBe(false);

    window.location = new URL('http://localhost:8080/konular?sort=popular');
    document.body.dispatchEvent(new CustomEvent('htmx:after:init'));

    expect(recentLink.classList.contains('sidebar-nav__link--active')).toBe(false);
    expect(popularLink.classList.contains('sidebar-nav__link--active')).toBe(true);

    window.location = new URL('http://localhost:8080/konular');
    document.body.dispatchEvent(new CustomEvent('htmx:after:init'));

    expect(recentLink.classList.contains('sidebar-nav__link--active')).toBe(true);
    expect(popularLink.classList.contains('sidebar-nav__link--active')).toBe(false);

    window.location = originalLocation;
  });

  it('gracefully handles localStorage throwing exceptions and defaults to full', () => {
    const errorStorage = {
      getItem: vi.fn(() => { throw new Error('SecurityError: Access Denied'); }),
      setItem: vi.fn(() => { throw new Error('SecurityError: Access Denied'); }),
      removeItem: vi.fn(),
      clear: vi.fn(),
      key: vi.fn(),
      get length() { return 0; }
    };
    Object.defineProperty(window, 'localStorage', { value: errorStorage, configurable: true, writable: true });

    initSidebarNav();
    const layout = document.getElementById('app-layout');
    const nav = document.getElementById('sidebar-nav');
    const toggle = document.getElementById('sidebar-toggle');

    expect(layout.getAttribute('data-sidebar-state')).toBe('full');
    expect(nav.getAttribute('data-sidebar-state')).toBe('full');

    expect(() => toggle.click()).not.toThrow();
    expect(layout.getAttribute('data-sidebar-state')).toBe('icons');
  });

  it('restores desktop state and removes mobile drawer attribute when resized to desktop', () => {
    Object.defineProperty(window, 'innerWidth', { writable: true, configurable: true, value: 768 });
    initSidebarNav();

    const toggle = document.getElementById('sidebar-toggle');
    toggle.click();
    expect(document.body.getAttribute('data-mobile-sidebar-open')).toBe('true');

    storageStore.set('sidebar_state_tenant-123_dark', 'icons');
    Object.defineProperty(window, 'innerWidth', { writable: true, configurable: true, value: 1200 });
    window.dispatchEvent(new Event('resize'));

    expect(document.body.hasAttribute('data-mobile-sidebar-open')).toBe(false);
    const layout = document.getElementById('app-layout');
    expect(layout.getAttribute('data-sidebar-state')).toBe('icons');
  });

  it('traps focus inside mobile drawer on Tab and Shift+Tab', () => {
    Object.defineProperty(window, 'innerWidth', { writable: true, configurable: true, value: 768 });
    initSidebarNav();

    const toggle = document.getElementById('sidebar-toggle');
    toggle.click();
    expect(document.body.getAttribute('data-mobile-sidebar-open')).toBe('true');

    const nav = document.getElementById('sidebar-nav');
    const focusables = nav.querySelectorAll('a[href], button:not([disabled])');
    const firstEl = focusables[0];
    const lastEl = focusables[focusables.length - 1];

    lastEl.focus();
    expect(document.activeElement).toBe(lastEl);

    const tabEvent = new KeyboardEvent('keydown', { key: 'Tab', bubbles: true, cancelable: true });
    document.dispatchEvent(tabEvent);
    expect(document.activeElement).toBe(firstEl);

    firstEl.focus();
    expect(document.activeElement).toBe(firstEl);

    const shiftTabEvent = new KeyboardEvent('keydown', { key: 'Tab', shiftKey: true, bubbles: true, cancelable: true });
    document.dispatchEvent(shiftTabEvent);
    expect(document.activeElement).toBe(lastEl);
  });

  it('marks layout as is-ready and persists sidebar state to cookie', async () => {
    initSidebarNav();
    const layout = document.getElementById('app-layout');
    const toggle = document.getElementById('sidebar-toggle');

    await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
    expect(layout.classList.contains('is-ready')).toBe(true);

    toggle.click();
    expect(document.cookie).toContain('sidebar_state=icons');

    toggle.click();
    expect(document.cookie).toContain('sidebar_state=closed');
  });

  it('reads state from cookie when localStorage has no entry', () => {
    document.cookie = 'sidebar_state=icons';
    initSidebarNav();
    const layout = document.getElementById('app-layout');
    expect(layout.getAttribute('data-sidebar-state')).toBe('icons');
  });
});
