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

  it('correctly identifies pagination navigation links and ignores filter requests', () => {
    const pageLink = document.getElementById('page-2-link');
    const filterForm = document.querySelector('[data-threads-filters]');

    expect(isPaginationNavigation({ elt: pageLink })).toBe(true);
    expect(isPaginationNavigation({ elt: filterForm })).toBe(false);
    expect(isPaginationNavigation({ elt: null })).toBe(false);
  });

  it('shows central loader immediately at the beginning of request and locks pagination buttons', () => {
    const page2Link = document.getElementById('page-2-link');
    const nextLink = document.getElementById('next-page-link');

    expect(centerLoader.classList.contains('is-visible')).toBe(false);
    expect(centerLoader.getAttribute('aria-hidden')).toBe('true');
    expect(page2Link.getAttribute('aria-disabled')).toBeNull();
    expect(page2Link.style.pointerEvents).toBe('');

    const beforeRequestEvent = new CustomEvent('htmx:beforeRequest', {
      bubbles: true,
      cancelable: true,
      detail: {
        elt: page2Link,
        target: region,
        pathInfo: { requestPath: '/category/tech?page=2' },
      },
    });
    document.dispatchEvent(beforeRequestEvent);

    expect(centerLoader.classList.contains('is-visible')).toBe(true);
    expect(centerLoader.getAttribute('aria-hidden')).toBe('false');

    expect(page2Link.getAttribute('aria-disabled')).toBe('true');
    expect(page2Link.classList.contains('is-disabled')).toBe(true);
    expect(page2Link.style.pointerEvents).toBe('none');

    expect(nextLink.getAttribute('aria-disabled')).toBe('true');
    expect(nextLink.classList.contains('is-disabled')).toBe(true);
    expect(nextLink.style.pointerEvents).toBe('none');

    expect(getPaginationLockState()).toBe(true);
  });

  it('prevents duplicate or conflicting requests while pagination is in progress', () => {
    const page2Link = document.getElementById('page-2-link');
    const nextLink = document.getElementById('next-page-link');

    const firstRequest = new CustomEvent('htmx:beforeRequest', {
      bubbles: true,
      cancelable: true,
      detail: {
        elt: page2Link,
        target: region,
      },
    });
    document.dispatchEvent(firstRequest);
    expect(firstRequest.defaultPrevented).toBe(false);

    const secondRequest = new CustomEvent('htmx:beforeRequest', {
      bubbles: true,
      cancelable: true,
      detail: {
        elt: nextLink,
        target: region,
      },
    });
    document.dispatchEvent(secondRequest);

    expect(secondRequest.defaultPrevented).toBe(true);
  });

  it('closes loader, unlocks buttons, scrolls to top, and updates URL on response (afterSwap)', () => {
    const pushStateSpy = vi.spyOn(window.history, 'pushState');
    const page2Link = document.getElementById('page-2-link');

    const detail = {
      elt: page2Link,
      target: region,
      pathInfo: { requestPath: '/category/tech?page=2' },
    };

    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', { bubbles: true, detail }));
    expect(centerLoader.classList.contains('is-visible')).toBe(true);

    document.dispatchEvent(new CustomEvent('htmx:afterSwap', { bubbles: true, detail }));

    expect(centerLoader.classList.contains('is-visible')).toBe(false);
    expect(centerLoader.getAttribute('aria-hidden')).toBe('true');

    expect(window.scrollTo).toHaveBeenCalledWith({ top: 0, left: 0, behavior: 'instant' });

    expect(pushStateSpy).toHaveBeenCalledWith(
      expect.objectContaining({ path: '/category/tech?page=2' }),
      '',
      '/category/tech?page=2'
    );

    expect(page2Link.getAttribute('aria-disabled')).toBeNull();
    expect(page2Link.classList.contains('is-disabled')).toBe(false);
    expect(page2Link.style.pointerEvents).toBe('');
    expect(getPaginationLockState()).toBe(false);
  });

  it('tracks the pagination request by xhr when HTMX replaces detail.elt after the swap', () => {
    const page2Link = document.getElementById('page-2-link');
    const xhr = { status: 0 };

    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', {
      bubbles: true,
      detail: {
        elt: page2Link,
        target: region,
        xhr,
        requestConfig: {},
      },
    }));

    expect(centerLoader.classList.contains('is-visible')).toBe(true);

    document.dispatchEvent(new CustomEvent('htmx:afterSwap', {
      bubbles: true,
      detail: {
        elt: document.body,
        target: region,
        xhr,
        requestConfig: {},
      },
    }));

    expect(centerLoader.classList.contains('is-visible')).toBe(false);
    expect(centerLoader.getAttribute('aria-hidden')).toBe('true');
    expect(getPaginationLockState()).toBe(false);
    expect(window.scrollTo).toHaveBeenCalledWith({ top: 0, left: 0, behavior: 'instant' });
  });

  it('keeps the document at the top after HTMX settles the swapped region', () => {
    const page2Link = document.getElementById('page-2-link');
    const xhr = { status: 200 };

    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', {
      bubbles: true,
      detail: { elt: page2Link, target: region, xhr, requestConfig: {} },
    }));

    window.scrollTo.mockClear();

    document.dispatchEvent(new CustomEvent('htmx:afterSettle', {
      bubbles: true,
      detail: { elt: region, target: region, xhr, requestConfig: {} },
    }));

    expect(window.scrollTo).toHaveBeenCalledWith({ top: 0, left: 0, behavior: 'instant' });
    expect(centerLoader.classList.contains('is-visible')).toBe(false);
    expect(getPaginationLockState()).toBe(false);
  });

  it('closes loader and unlocks buttons on error (responseError, sendError, timeout)', () => {
    const page2Link = document.getElementById('page-2-link');
    const detail = {
      elt: page2Link,
      target: region,
    };

    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', { bubbles: true, detail }));
    expect(centerLoader.classList.contains('is-visible')).toBe(true);

    document.dispatchEvent(new CustomEvent('htmx:responseError', { bubbles: true, detail }));
    expect(centerLoader.classList.contains('is-visible')).toBe(false);
    expect(centerLoader.getAttribute('aria-hidden')).toBe('true');
    expect(getPaginationLockState()).toBe(false);
    expect(page2Link.style.pointerEvents).toBe('');

    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', { bubbles: true, detail }));
    expect(centerLoader.classList.contains('is-visible')).toBe(true);

    document.dispatchEvent(new CustomEvent('htmx:sendError', { bubbles: true, detail }));
    expect(centerLoader.classList.contains('is-visible')).toBe(false);
    expect(getPaginationLockState()).toBe(false);

    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', { bubbles: true, detail }));
    expect(centerLoader.classList.contains('is-visible')).toBe(true);

    document.dispatchEvent(new CustomEvent('htmx:timeout', { bubbles: true, detail }));
    expect(centerLoader.classList.contains('is-visible')).toBe(false);
    expect(getPaginationLockState()).toBe(false);
  });

  it('closes loader and unlocks buttons on request abort', () => {
    const page2Link = document.getElementById('page-2-link');
    const detail = {
      elt: page2Link,
      target: region,
    };

    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', { bubbles: true, detail }));
    expect(centerLoader.classList.contains('is-visible')).toBe(true);

    document.dispatchEvent(new CustomEvent('htmx:abort', { bubbles: true, detail }));
    expect(centerLoader.classList.contains('is-visible')).toBe(false);
    expect(centerLoader.getAttribute('aria-hidden')).toBe('true');
    expect(getPaginationLockState()).toBe(false);
    expect(page2Link.style.pointerEvents).toBe('');
  });

  it('closes loader and resets state on browser back/forward history navigation', () => {
    const page2Link = document.getElementById('page-2-link');
    const detail = {
      elt: page2Link,
      target: region,
    };

    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', { bubbles: true, detail }));
    expect(centerLoader.classList.contains('is-visible')).toBe(true);

    window.dispatchEvent(new PopStateEvent('popstate'));
    expect(centerLoader.classList.contains('is-visible')).toBe(false);
    expect(centerLoader.getAttribute('aria-hidden')).toBe('true');
    expect(getPaginationLockState()).toBe(false);

    document.dispatchEvent(new CustomEvent('beforeRequest', { bubbles: true, detail }));
    showCenterLoader();
    expect(centerLoader.classList.contains('is-visible')).toBe(true);

    document.dispatchEvent(new CustomEvent('htmx:historyRestore', { bubbles: true }));
    expect(centerLoader.classList.contains('is-visible')).toBe(true);
    expect(centerLoader.getAttribute('aria-hidden')).toBe('false');
  });

  it('does not trigger loader or locking for filter and toolbar operations', () => {
    const filterForm = document.querySelector('[data-threads-filters]');
    const filterDetail = {
      elt: filterForm,
      target: region,
      pathInfo: { requestPath: '/category/tech?sort=recent' },
    };

    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', { bubbles: true, detail: filterDetail }));

    expect(centerLoader.classList.contains('is-visible')).toBe(false);
    expect(getPaginationLockState()).toBe(false);

    const page2Link = document.getElementById('page-2-link');
    expect(page2Link.style.pointerEvents).toBe('');
  });
});
