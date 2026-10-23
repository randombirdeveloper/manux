import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { setupProgressBar } from '../../themes/default/assets/js/core/progress-bar.js';
import { configureHtmx } from '../../themes/default/assets/js/core/app.js';
import NavigationAssetManager from '../../themes/default/assets/js/core/asset-manager.js';

describe('Navigation and History Ownership', () => {
  beforeEach(() => {
    document.body.innerHTML = `
      <div id="spa-progress-bar" class="spa-progress-bar"></div>
      <div id="main-content">
        <div class="category-card" data-href="/categories/general" tabindex="0">
          <div class="category-card__inner">
            <a href="/categories/general" class="category-card__title-link">General Discussion</a>
          </div>
        </div>
        <div class="forum-row" data-href="/threads/my-topic" tabindex="0">
          <a href="/threads/my-topic" class="thread-title">My Topic</a>
        </div>
      </div>
    `;

    window.scrollTo = vi.fn();
    window.htmx = {
      ajax: vi.fn(),
      config: {},
    };

    configureHtmx();
    setupProgressBar();
    NavigationAssetManager.init();
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it('delegates card click to the inner link for boosted navigation', () => {
    const card = document.querySelector('.category-card');
    const link = card.querySelector('a');
    link.addEventListener('click', (e) => e.preventDefault());
    const clickSpy = vi.spyOn(link, 'click');

    card.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));

    expect(clickSpy).toHaveBeenCalled();
  });

  it('delegates Enter keydown on focused card to the inner link', () => {
    const card = document.querySelector('.category-card');
    const link = card.querySelector('a');
    link.addEventListener('click', (e) => e.preventDefault());
    const clickSpy = vi.spyOn(link, 'click');

    card.focus();
    card.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));

    expect(clickSpy).toHaveBeenCalled();
  });

  it('does not push history on aborted requests or network errors', () => {
    const pushStateSpy = vi.spyOn(window.history, 'pushState');
    const detail = { boosted: true, target: document.getElementById('main-content') };

    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', { detail }));
    document.dispatchEvent(new CustomEvent('htmx:abort', { detail }));

    expect(pushStateSpy).not.toHaveBeenCalled();

    document.dispatchEvent(new CustomEvent('htmx:sendError', { detail }));
    document.dispatchEvent(new CustomEvent('htmx:timeout', { detail }));

    expect(pushStateSpy).not.toHaveBeenCalled();
  });

  it('updates history pushState on successful 404 or 403 boosted error swap', () => {
    const pushStateSpy = vi.spyOn(window.history, 'pushState');
    const detail = {
      boosted: true,
      target: document.getElementById('main-content'),
      xhr: { status: 404 },
      pathInfo: { requestPath: '/not-found-page' },
      shouldSwap: false,
      isError: true
    };

    document.dispatchEvent(new CustomEvent('htmx:beforeSwap', { detail }));

    expect(detail.shouldSwap).toBe(true);
    expect(pushStateSpy).toHaveBeenCalledWith({}, '', '/not-found-page');
  });

  it('configures htmx with refreshOnHistoryMiss and historyCacheSize', () => {
    expect(window.htmx?.config?.refreshOnHistoryMiss).toBe(true);
    expect(window.htmx?.config?.historyCacheSize).toBe(20);
  });

  it('rejects swap and falls back to full navigation if main-content response lacks main element', () => {
    const originalLocation = window.location.href;
    const detail = {
      target: document.getElementById('main-content'),
      shouldSwap: true,
      xhr: {
        status: 200,
        responseText: '<div class="only-a-fragment">No main content here</div>',
        responseURL: '/categories/general',
      },
    };

    document.dispatchEvent(new CustomEvent('htmx:beforeSwap', { detail }));

    expect(detail.shouldSwap).toBe(false);
  });

  it('clears pending transition classes while saving history to avoid frozen snapshot', () => {
    const main = document.getElementById('main-content');
    main.classList.add('page-content-pending');
    document.body.classList.add('is-page-transitioning');

    document.dispatchEvent(new CustomEvent('htmx:beforeHistorySave'));

    expect(main.classList.contains('page-content-pending')).toBe(false);
    expect(document.body.classList.contains('is-page-transitioning')).toBe(false);
  });
});
