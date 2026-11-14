import { describe, it, expect, beforeEach, beforeAll, vi } from 'vitest';
import { initBlogViewMode } from '../../themes/default/assets/js/blog-view.js';

describe('Blog View Mode Component', () => {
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
    document.cookie = 'blog_layout_mode=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';

    document.body.innerHTML = `
      <div class="blog-view-toggle" role="group" aria-label="View Mode">
        <button type="button" class="blog-view-toggle__btn is-active" data-blog-view-mode="top" aria-pressed="true">
          <span>Top</span>
        </button>
        <button type="button" class="blog-view-toggle__btn" data-blog-view-mode="sidebar" aria-pressed="false">
          <span>Sidebar</span>
        </button>
      </div>

      <div class="blog-hero-slot" id="blog-hero-slot">Hero</div>

      <div id="blog-filters-top-slot" class="blog-filters-top-slot">
        <form id="blog-filter-form" class="blog-filter-form" method="get" action="/blog">
          <input type="search" name="q" value="" placeholder="Search..." />
          <select name="sort">
            <option value="newest" selected>Newest</option>
            <option value="popular">Popular</option>
          </select>
          <select name="category">
            <option value="">All</option>
            <option value="2">Technology</option>
          </select>
        </form>
      </div>

      <div class="blog-layout" data-layout-mode="top">
        <main class="blog-main-content">
          <div class="blog-cards-grid">
            <article class="blog-card"></article>
          </div>
          <div id="blog-widgets-bottom-slot" class="blog-widgets-bottom-slot">
            <div id="blog-widgets-container" class="blog-widgets-container">
              <div class="blog-widget" id="widget-categories">Categories</div>
              <div class="blog-widget" id="widget-tags">Tags</div>
            </div>
          </div>
        </main>
        <aside class="blog-sidebar" id="blog-sidebar-slot"></aside>
      </div>
    `;
  });

  it('initializes with top mode as default and slots elements correctly', () => {
    initBlogViewMode(document);

    const layout = document.querySelector('.blog-layout');
    const topBtn = document.querySelector('[data-blog-view-mode="top"]');
    const sidebarBtn = document.querySelector('[data-blog-view-mode="sidebar"]');
    const topSlot = document.querySelector('#blog-filters-top-slot');
    const form = document.querySelector('#blog-filter-form');
    const bottomSlot = document.querySelector('#blog-widgets-bottom-slot');
    const widgets = document.querySelector('#blog-widgets-container');

    expect(layout.getAttribute('data-layout-mode')).toBe('top');
    expect(topBtn.classList.contains('is-active')).toBe(true);
    expect(topBtn.getAttribute('aria-pressed')).toBe('true');
    expect(sidebarBtn.classList.contains('is-active')).toBe(false);
    expect(sidebarBtn.getAttribute('aria-pressed')).toBe('false');
    expect(topSlot.contains(form)).toBe(true);
    expect(bottomSlot.contains(widgets)).toBe(true);
  });

  it('switches to sidebar mode upon clicking sidebar toggle button', () => {
    initBlogViewMode(document);

    const sidebarBtn = document.querySelector('[data-blog-view-mode="sidebar"]');
    const topBtn = document.querySelector('[data-blog-view-mode="top"]');
    const layout = document.querySelector('.blog-layout');
    const sidebarSlot = document.querySelector('#blog-sidebar-slot');
    const form = document.querySelector('#blog-filter-form');
    const widgets = document.querySelector('#blog-widgets-container');

    sidebarBtn.click();

    expect(layout.getAttribute('data-layout-mode')).toBe('sidebar');
    expect(sidebarBtn.classList.contains('is-active')).toBe(true);
    expect(sidebarBtn.getAttribute('aria-pressed')).toBe('true');
    expect(topBtn.classList.contains('is-active')).toBe(false);
    expect(topBtn.getAttribute('aria-pressed')).toBe('false');

    expect(sidebarSlot.contains(form)).toBe(true);
    expect(sidebarSlot.contains(widgets)).toBe(true);
    expect(sidebarSlot.firstChild).toBe(form);
    expect(window.localStorage.getItem('blog_layout_mode')).toBe('sidebar');
    expect(document.cookie).toContain('blog_layout_mode=sidebar');
  });

  it('switches back to top mode upon clicking top toggle button', () => {
    initBlogViewMode(document);

    const sidebarBtn = document.querySelector('[data-blog-view-mode="sidebar"]');
    const topBtn = document.querySelector('[data-blog-view-mode="top"]');
    const layout = document.querySelector('.blog-layout');
    const topSlot = document.querySelector('#blog-filters-top-slot');
    const bottomSlot = document.querySelector('#blog-widgets-bottom-slot');
    const form = document.querySelector('#blog-filter-form');
    const widgets = document.querySelector('#blog-widgets-container');

    sidebarBtn.click();
    expect(layout.getAttribute('data-layout-mode')).toBe('sidebar');

    topBtn.click();
    expect(layout.getAttribute('data-layout-mode')).toBe('top');
    expect(topBtn.classList.contains('is-active')).toBe(true);
    expect(topBtn.getAttribute('aria-pressed')).toBe('true');
    expect(sidebarBtn.classList.contains('is-active')).toBe(false);
    expect(sidebarBtn.getAttribute('aria-pressed')).toBe('false');

    expect(topSlot.contains(form)).toBe(true);
    expect(bottomSlot.contains(widgets)).toBe(true);
    expect(window.localStorage.getItem('blog_layout_mode')).toBe('top');
    expect(document.cookie).toContain('blog_layout_mode=top');
  });

  it('preserves unsubmitted input values and selected options across mode switches', () => {
    initBlogViewMode(document);

    const form = document.querySelector('#blog-filter-form');
    const searchInput = form.querySelector('input[name="q"]');
    const sortSelect = form.querySelector('select[name="sort"]');
    const categorySelect = form.querySelector('select[name="category"]');

    searchInput.value = 'Clean Architecture';
    sortSelect.value = 'popular';
    categorySelect.value = '2';

    const sidebarBtn = document.querySelector('[data-blog-view-mode="sidebar"]');
    sidebarBtn.click();

    expect(searchInput.value).toBe('Clean Architecture');
    expect(sortSelect.value).toBe('popular');
    expect(categorySelect.value).toBe('2');

    const topBtn = document.querySelector('[data-blog-view-mode="top"]');
    topBtn.click();

    expect(searchInput.value).toBe('Clean Architecture');
    expect(sortSelect.value).toBe('popular');
    expect(categorySelect.value).toBe('2');
  });

  it('supports keyboard navigation using Enter and Space keys', () => {
    initBlogViewMode(document);

    const sidebarBtn = document.querySelector('[data-blog-view-mode="sidebar"]');
    const topBtn = document.querySelector('[data-blog-view-mode="top"]');
    const layout = document.querySelector('.blog-layout');

    const enterEvent = new KeyboardEvent('keydown', { key: 'Enter', bubbles: true });
    sidebarBtn.dispatchEvent(enterEvent);
    expect(layout.getAttribute('data-layout-mode')).toBe('sidebar');

    const spaceEvent = new KeyboardEvent('keydown', { key: ' ', bubbles: true });
    topBtn.dispatchEvent(spaceEvent);
    expect(layout.getAttribute('data-layout-mode')).toBe('top');
  });

  it('reads initial mode from localStorage when available', () => {
    storageStore.set('blog_layout_mode', 'sidebar');

    initBlogViewMode(document);

    const layout = document.querySelector('.blog-layout');
    const sidebarBtn = document.querySelector('[data-blog-view-mode="sidebar"]');
    const sidebarSlot = document.querySelector('#blog-sidebar-slot');
    const form = document.querySelector('#blog-filter-form');

    expect(layout.getAttribute('data-layout-mode')).toBe('sidebar');
    expect(sidebarBtn.classList.contains('is-active')).toBe(true);
    expect(sidebarSlot.contains(form)).toBe(true);
  });

  it('handles htmx lifecycle events idempotently', () => {
    initBlogViewMode(document);

    const swapEvent = new CustomEvent('htmx:after:swap', { detail: { target: document.body } });
    document.dispatchEvent(swapEvent);

    const restoreEvent = new CustomEvent('app:historyRestored');
    document.dispatchEvent(restoreEvent);

    const sidebarBtn = document.querySelector('[data-blog-view-mode="sidebar"]');
    sidebarBtn.click();

    const layout = document.querySelector('.blog-layout');
    expect(layout.getAttribute('data-layout-mode')).toBe('sidebar');
  });

  it('preserves hero slot visibility across view mode switches', () => {
    initBlogViewMode(document);

    const heroSlot = document.querySelector('#blog-hero-slot');
    const sidebarBtn = document.querySelector('[data-blog-view-mode="sidebar"]');
    const topBtn = document.querySelector('[data-blog-view-mode="top"]');

    expect(heroSlot.style.display).not.toBe('none');

    sidebarBtn.click();
    expect(heroSlot.style.display).not.toBe('none');

    topBtn.click();
    expect(heroSlot.style.display).not.toBe('none');
  });
});
