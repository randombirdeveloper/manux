import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import {
  setupPaginationNavigation,
  isPaginationNavigation,
  lockPaginationButtons,
  unlockPaginationButtons,
  showCenterLoader,
  hideCenterLoader,
  getPaginationLockState,
  resetPaginationState
} from '../../themes/default/assets/js/core/pagination-navigation.js';
import { abortError, htmxEvent, makeCtx } from './helpers/htmx-ctx.js';

describe('Category & Thread Pagination Navigation Lifecycle Test', () => {
  let centerLoader;
  let region;

  beforeEach(() => {
    vi.useFakeTimers();
    document.head.innerHTML = `
      <meta name="csrf-token" content="test-token" />
      <div data-loading-text="Sayfa yükleniyor…"></div>
    `;
    document.body.innerHTML = `
      <div id="spa-progress-bar" class="spa-progress-bar"></div>
      <div id="spa-center-loader" class="spa-center-loader" data-loading-text="Sayfa yükleniyor…" role="status" aria-live="polite" aria-atomic="true" aria-hidden="true" hx-preserve="true">
        <i class="fa-solid fa-circle-notch fa-spin"></i>
        <span data-loading-label>Sayfa yükleniyor…</span>
      </div>
      <main id="main-content">
        <div id="thread-list-region" class="thread-list-region w-full">
          <form class="threads-toolbar__filters" data-threads-filters hx-get="/category/tech" hx-target="#thread-list-region" hx-swap="outerHTML">
            <select name="sort"><option value="recent">Recent</option></select>
          </form>
          <div class="discussion-pagination">
            <nav class="pagination-nav" aria-label="Sayfa">
              <ul class="pagination">
                <li class="page-item page-item--disabled" aria-disabled="true">
                  <span class="page-link"><i class="fa-solid fa-chevron-left"></i></span>
                </li>
                <li class="page-item page-item--active" aria-current="page">
                  <a href="/category/tech?page=1" class="page-link" hx-get="/category/tech?page=1" hx-target="#thread-list-region" hx-swap="outerHTML" hx-push-url="true" data-pagination-nav="true">1</a>
                </li>
                <li class="page-item">
                  <a id="page-2-link" href="/category/tech?page=2" class="page-link" hx-get="/category/tech?page=2" hx-target="#thread-list-region" hx-swap="outerHTML" hx-push-url="true" data-pagination-nav="true">2</a>
                </li>
                <li class="page-item">
                  <a id="next-page-link" href="/category/tech?page=2" class="page-link" rel="next" aria-label="Sonraki" hx-get="/category/tech?page=2" hx-target="#thread-list-region" hx-swap="outerHTML" hx-push-url="true" data-pagination-nav="true"><i class="fa-solid fa-chevron-right"></i></a>
                </li>
              </ul>
            </nav>
          </div>
        </div>
      </main>
    `;

    centerLoader = document.getElementById('spa-center-loader');
    region = document.getElementById('thread-list-region');
    window.scrollTo = vi.fn();

    resetPaginationState();
    setupPaginationNavigation();
  });

  afterEach(() => {
    resetPaginationState();
    vi.restoreAllMocks();
    vi.useRealTimers();
  });

  const paginationCtx = (link) => makeCtx({ source: link, boosted: false, target: region, url: link?.getAttribute('href') ?? '' });

  const dispatch = (name, ctx, extra) => {
    const event = htmxEvent(name, ctx, extra);
    document.dispatchEvent(event);
    return event;
  };

  it('correctly identifies pagination navigation links and ignores filter requests', () => {
    const pageLink = document.getElementById('page-2-link');
    const filterForm = document.querySelector('[data-threads-filters]');

    expect(isPaginationNavigation({ ctx: paginationCtx(pageLink) })).toBe(true);
    expect(isPaginationNavigation({ ctx: paginationCtx(filterForm) })).toBe(false);
    expect(isPaginationNavigation({ ctx: paginationCtx(null) })).toBe(false);
    expect(isPaginationNavigation({})).toBe(false);
  });

  it('shows central loader immediately at the beginning of request and locks pagination buttons', () => {
    const page2Link = document.getElementById('page-2-link');
    const nextLink = document.getElementById('next-page-link');

    expect(centerLoader.classList.contains('is-visible')).toBe(false);
    expect(centerLoader.getAttribute('aria-hidden')).toBe('true');
    expect(page2Link.getAttribute('aria-disabled')).toBeNull();

    dispatch('htmx:before:request', paginationCtx(page2Link));

    expect(centerLoader.classList.contains('is-visible')).toBe(true);
    expect(centerLoader.getAttribute('aria-hidden')).toBe('false');

    expect(page2Link.getAttribute('aria-disabled')).toBe('true');
    expect(page2Link.classList.contains('is-disabled')).toBe(true);
    expect(nextLink.getAttribute('aria-disabled')).toBe('true');
    expect(nextLink.classList.contains('is-disabled')).toBe(true);

    expect(getPaginationLockState()).toBe(true);
  });

  it('prevents duplicate or conflicting requests while pagination is in progress', () => {
    const page2Link = document.getElementById('page-2-link');
    const nextLink = document.getElementById('next-page-link');

    expect(dispatch('htmx:before:request', paginationCtx(page2Link)).defaultPrevented).toBe(false);
    expect(dispatch('htmx:before:request', paginationCtx(nextLink)).defaultPrevented).toBe(true);
  });

  it('closes loader, unlocks buttons and scrolls to top once the response is swapped', () => {
    const page2Link = document.getElementById('page-2-link');
    const ctx = paginationCtx(page2Link);

    dispatch('htmx:before:request', ctx);
    expect(centerLoader.classList.contains('is-visible')).toBe(true);

    dispatch('htmx:after:swap', ctx);

    expect(centerLoader.classList.contains('is-visible')).toBe(false);
    expect(centerLoader.getAttribute('aria-hidden')).toBe('true');
    expect(window.scrollTo).toHaveBeenCalledWith({ top: 0, left: 0, behavior: 'instant' });
    expect(page2Link.getAttribute('aria-disabled')).toBeNull();
    expect(page2Link.classList.contains('is-disabled')).toBe(false);
    expect(getPaginationLockState()).toBe(false);
  });

  it('tracks the pagination request by its context when the source element changes after the swap', () => {
    const ctx = paginationCtx(document.getElementById('page-2-link'));

    dispatch('htmx:before:request', ctx);
    expect(centerLoader.classList.contains('is-visible')).toBe(true);

    ctx.sourceElement = document.body;
    dispatch('htmx:after:swap', ctx);

    expect(centerLoader.classList.contains('is-visible')).toBe(false);
    expect(centerLoader.getAttribute('aria-hidden')).toBe('true');
    expect(getPaginationLockState()).toBe(false);
    expect(window.scrollTo).toHaveBeenCalledWith({ top: 0, left: 0, behavior: 'instant' });
  });

  it('closes loader and unlocks buttons on response error and transport error', () => {
    const page2Link = document.getElementById('page-2-link');
    const ctx = paginationCtx(page2Link);

    dispatch('htmx:before:request', ctx);
    expect(centerLoader.classList.contains('is-visible')).toBe(true);

    dispatch('htmx:response:error', ctx);
    expect(centerLoader.classList.contains('is-visible')).toBe(false);
    expect(centerLoader.getAttribute('aria-hidden')).toBe('true');
    expect(getPaginationLockState()).toBe(false);
    expect(page2Link.getAttribute('aria-disabled')).toBeNull();

    dispatch('htmx:before:request', ctx);
    expect(centerLoader.classList.contains('is-visible')).toBe(true);

    dispatch('htmx:error', ctx, { error: new Error('network') });
    expect(centerLoader.classList.contains('is-visible')).toBe(false);
    expect(getPaginationLockState()).toBe(false);
  });

  it('closes loader and unlocks buttons on request abort', () => {
    const page2Link = document.getElementById('page-2-link');
    const ctx = paginationCtx(page2Link);

    dispatch('htmx:before:request', ctx);
    expect(centerLoader.classList.contains('is-visible')).toBe(true);

    dispatch('htmx:error', ctx, { error: abortError() });
    expect(centerLoader.classList.contains('is-visible')).toBe(false);
    expect(centerLoader.getAttribute('aria-hidden')).toBe('true');
    expect(getPaginationLockState()).toBe(false);
    expect(page2Link.getAttribute('aria-disabled')).toBeNull();
  });

  it('closes loader and resets state on browser back/forward history navigation', () => {
    const page2Link = document.getElementById('page-2-link');

    dispatch('htmx:before:request', paginationCtx(page2Link));
    expect(centerLoader.classList.contains('is-visible')).toBe(true);

    window.dispatchEvent(new PopStateEvent('popstate'));
    expect(centerLoader.classList.contains('is-visible')).toBe(false);
    expect(centerLoader.getAttribute('aria-hidden')).toBe('true');
    expect(getPaginationLockState()).toBe(false);

    showCenterLoader();
    expect(centerLoader.classList.contains('is-visible')).toBe(true);

    document.dispatchEvent(new CustomEvent('htmx:before:history:restore', { bubbles: true }));
    expect(getPaginationLockState()).toBe(false);
  });

  it('does not trigger loader or locking for filter and toolbar operations', () => {
    const filterForm = document.querySelector('[data-threads-filters]');

    dispatch('htmx:before:request', paginationCtx(filterForm));

    expect(centerLoader.classList.contains('is-visible')).toBe(false);
    expect(getPaginationLockState()).toBe(false);
    expect(document.getElementById('page-2-link').getAttribute('aria-disabled')).toBeNull();
  });
});