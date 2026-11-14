import { describe, it, expect, beforeEach, vi } from 'vitest';
import { initHeader } from '../../themes/default/assets/js/header.js';
import { routePath } from './routes.js';

describe('Header Lifecycle and Listener Idempotency', () => {
  beforeEach(() => {
    document.body.innerHTML = `
      <header id="site-header" class="site-header">
        <div class="site-header__inner">
          <div class="site-header__brand">
            <a href="${routePath('forum.index')}">Manux</a>
          </div>

          <div class="site-header__search" role="search">
            <input type="search" id="global-search-input" class="site-header__search-input" />
            <button type="button" class="site-header__search-kbd">⌘K</button>
          </div>

          <nav class="navbar site-header__nav" role="navigation">
            <a href="${routePath('forum.index')}" class="site-header__nav-link site-header__nav-link--active">Home</a>
            <a href="${routePath('threads.index')}" class="site-header__nav-link">Discussions</a>
            <a href="/leaderboard" class="site-header__nav-link">Leaderboard</a>
          </nav>

          <div class="site-header__utilities">
            <button id="mobile-search-toggle" class="site-header__mobile-search-toggle" aria-expanded="false">Search</button>
            <button id="mobile-menu-toggle" class="site-header__mobile-toggle" aria-expanded="false">Menu</button>

            <div class="dropdown">
              <button class="dropdown-toggle" aria-expanded="false">User</button>
              <div class="dropdown-menu">
                <a href="/profile">Profile</a>
              </div>
            </div>

            <div class="sidebar-widget" data-widget-id="recent">
              <div class="sidebar-widget__header" data-widget-toggle>Toggle Widget</div>
            </div>

            <a href="/lang/tr" class="language-selection-btn">TR</a>
          </div>
        </div>

        <div id="mobile-search-bar" class="site-header__mobile-search-bar hidden">
          <input type="search" id="mobile-search-input" />
          <button id="mobile-search-close">Close</button>
        </div>

        <div id="mobile-nav-menu" class="mobile-nav-menu hidden">
          <a href="${routePath('forum.index')}">Home</a>
          <a href="${routePath('threads.index')}">Threads</a>
        </div>
      </header>
    `;
  });

  it('initializes 4-zone header and handles mobile menu toggle cleanly', () => {
    initHeader();
    const btn = document.getElementById('mobile-menu-toggle');
    const menu = document.getElementById('mobile-nav-menu');
    const nav = document.querySelector('.site-header__nav');
    const search = document.querySelector('.site-header__search');

    expect(nav).not.toBeNull();
    expect(search).not.toBeNull();
    expect(btn.dataset.headerBound).toBe('true');
    expect(menu.classList.contains('hidden')).toBe(true);

    btn.click();
    expect(menu.classList.contains('hidden')).toBe(false);
    expect(btn.getAttribute('aria-expanded')).toBe('true');

    btn.click();
    expect(menu.classList.contains('hidden')).toBe(true);
    expect(btn.getAttribute('aria-expanded')).toBe('false');
  });

  it('calling initHeader multiple times does not add duplicate listeners', () => {
    initHeader();
    initHeader();
    initHeader();

    const btn = document.getElementById('mobile-menu-toggle');
    const menu = document.getElementById('mobile-nav-menu');

    btn.click();
    expect(menu.classList.contains('hidden')).toBe(false);
    expect(btn.getAttribute('aria-expanded')).toBe('true');

    btn.click();
    expect(menu.classList.contains('hidden')).toBe(true);
    expect(btn.getAttribute('aria-expanded')).toBe('false');
  });

  it('handles mobile search bar open, close button, and Escape key', () => {
    initHeader();
    const searchToggle = document.getElementById('mobile-search-toggle');
    const searchBar = document.getElementById('mobile-search-bar');
    const searchClose = document.getElementById('mobile-search-close');

    expect(searchBar.classList.contains('hidden')).toBe(true);

    searchToggle.click();
    expect(searchBar.classList.contains('hidden')).toBe(false);
    expect(searchToggle.getAttribute('aria-expanded')).toBe('true');

    searchClose.click();
    expect(searchBar.classList.contains('hidden')).toBe(true);
    expect(searchToggle.getAttribute('aria-expanded')).toBe('false');
  });

  it('handles dropdown toggle and outside click closing', () => {
    initHeader();
    const toggle = document.querySelector('.dropdown-toggle');
    const dropdown = toggle.closest('.dropdown');
    const menu = dropdown.querySelector('.dropdown-menu');

    toggle.click();
    expect(dropdown.classList.contains('is-active')).toBe(true);
    expect(menu.classList.contains('show')).toBe(true);

    document.body.click();
    expect(dropdown.classList.contains('is-active')).toBe(false);
    expect(menu.classList.contains('show')).toBe(false);
  });

  it('closes dropdown when clicking dropdown menu link or pressing Escape', () => {
    initHeader();
    const toggle = document.querySelector('.dropdown-toggle');
    const dropdown = toggle.closest('.dropdown');
    const menu = dropdown.querySelector('.dropdown-menu');
    const item = menu.querySelector('a');

    toggle.click();
    expect(dropdown.classList.contains('is-active')).toBe(true);
    expect(menu.classList.contains('show')).toBe(true);

    item.click();
    expect(dropdown.classList.contains('is-active')).toBe(false);
    expect(menu.classList.contains('show')).toBe(false);

    toggle.click();
    expect(dropdown.classList.contains('is-active')).toBe(true);

    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
    expect(dropdown.classList.contains('is-active')).toBe(false);
    expect(menu.classList.contains('show')).toBe(false);
  });

  it('re-attaches cleanly after HTMX transition without duplicating on existing elements', () => {
    initHeader();

    const extraDropdown = document.createElement('div');
    extraDropdown.className = 'dropdown';
    extraDropdown.innerHTML = `
      <button class="dropdown-toggle" id="extra-toggle" aria-expanded="false">Extra</button>
      <div class="dropdown-menu"><a href="/extra">Extra</a></div>
    `;
    document.getElementById('site-header').appendChild(extraDropdown);

    document.dispatchEvent(new CustomEvent('htmx:after:init', { detail: { elt: extraDropdown } }));

    const extraToggle = document.getElementById('extra-toggle');
    expect(extraToggle.dataset.headerBound).toBe('true');

    extraToggle.click();
    expect(extraDropdown.classList.contains('is-active')).toBe(true);
  });

  it('applies compact nav mode when innerWidth is below 1200', () => {
    Object.defineProperty(window, 'innerWidth', { configurable: true, value: 1024 });
    initHeader();
    const header = document.getElementById('site-header');
    expect(header.classList.contains('site-header--compact-nav')).toBe(true);
  });

  it('measures required width and enters compact mode when desktop width is insufficient', () => {
    Object.defineProperty(window, 'innerWidth', { configurable: true, value: 1280 });
    const header = document.getElementById('site-header');
    const inner = header.querySelector('.site-header__inner');
    const nav = header.querySelector('.site-header__nav');
    const brand = header.querySelector('.site-header__brand');
    const utilities = header.querySelector('.site-header__utilities');

    Object.defineProperty(inner, 'clientWidth', { configurable: true, value: 600 });
    Object.defineProperty(brand, 'offsetWidth', { configurable: true, value: 150 });
    Object.defineProperty(nav, 'offsetWidth', { configurable: true, value: 400 });
    Object.defineProperty(nav, 'scrollWidth', { configurable: true, value: 400 });
    Object.defineProperty(utilities, 'offsetWidth', { configurable: true, value: 200 });

    initHeader();
    expect(header.classList.contains('site-header--compact-nav')).toBe(true);

    Object.defineProperty(inner, 'clientWidth', { configurable: true, value: 1200 });
    window.dispatchEvent(new Event('resize'));
    expect(header.classList.contains('site-header--compact-nav')).toBe(false);
  });
});
