import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import { setupProgressBar } from '../../themes/default/assets/js/core/app.js';

describe('SPA Top Progress Bar (spa-progress-bar)', () => {
  let bar;

  beforeEach(() => {
    vi.useFakeTimers();
    document.body.innerHTML = `
      <div id="spa-progress-bar" class="spa-progress-bar" hx-preserve="true"></div>
      <main id="main-content" class="site-main">
        <div>Initial Content</div>
      </main>
      <div id="notification-drawer"></div>
    `;
    bar = document.getElementById('spa-progress-bar');
    window.scrollTo = vi.fn();
    setupProgressBar();
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it('triggers immediately on boosted navigation and transitions to loading after 200ms', () => {
    expect(bar.classList.contains('is-active')).toBe(false);

    // Boosted navigation begins
    const event = new CustomEvent('htmx:beforeRequest', {
      detail: { boosted: true, target: document.getElementById('main-content') },
    });
    document.dispatchEvent(event);

    // Immediately visible
    expect(bar.classList.contains('is-active')).toBe(true);
    expect(bar.classList.contains('is-loading')).toBe(false);

    // After 100ms, still in initial active state
    vi.advanceTimersByTime(100);
    expect(bar.classList.contains('is-active')).toBe(true);
    expect(bar.classList.contains('is-loading')).toBe(false);

    // After 200ms, transitions to waiting / loading state
    vi.advanceTimersByTime(100);
    expect(bar.classList.contains('is-loading')).toBe(true);
  });

  it('does NOT trigger on component or notification requests', () => {
    const componentEvent = new CustomEvent('htmx:beforeRequest', {
      detail: {
        boosted: false,
        target: document.getElementById('notification-drawer'),
      },
    });
    document.dispatchEvent(componentEvent);

    expect(bar.classList.contains('is-active')).toBe(false);
    expect(bar.classList.contains('is-loading')).toBe(false);

    vi.advanceTimersByTime(300);
    expect(bar.classList.contains('is-active')).toBe(false);
  });

  it('maintains visibility for at least 200ms even on fast transitions', () => {
    const detail = { boosted: true, target: document.getElementById('main-content') };

    // Request starts
    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', { detail }));
    expect(bar.classList.contains('is-active')).toBe(true);

    // Fast server response in 50ms
    vi.advanceTimersByTime(50);
    document.dispatchEvent(new CustomEvent('htmx:beforeSwap', { detail }));
    document.dispatchEvent(new CustomEvent('htmx:afterSwap', { detail }));

    // At 50ms, it should STILL be active because minimum 200ms has not passed yet!
    expect(bar.classList.contains('is-finished')).toBe(false);

    // Advance remaining 150ms (total 200ms)
    vi.advanceTimersByTime(150);
    expect(bar.classList.contains('is-finished')).toBe(true);

    // After fadeout delay (250ms), bar resets completely
    vi.advanceTimersByTime(250);
    expect(bar.classList.contains('is-active')).toBe(false);
    expect(bar.classList.contains('is-finished')).toBe(false);
  });

  it('shows red error state on HTTP/network error and clears after 500ms without getting stuck', () => {
    const detail = { boosted: true, target: document.getElementById('main-content') };

    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', { detail }));
    expect(bar.classList.contains('is-active')).toBe(true);

    // Network / HTTP error occurs
    document.dispatchEvent(new CustomEvent('htmx:responseError', { detail }));

    expect(bar.classList.contains('is-error')).toBe(true);
    expect(bar.classList.contains('is-active')).toBe(false);

    // Stays red for 500ms
    vi.advanceTimersByTime(400);
    expect(bar.classList.contains('is-error')).toBe(true);

    // Cleared after 500ms
    vi.advanceTimersByTime(150);
    expect(bar.classList.contains('is-error')).toBe(false);
  });

  it('aborted request resets bar immediately without getting stuck', () => {
    const detail = { boosted: true, target: document.getElementById('main-content') };

    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', { detail }));
    expect(bar.classList.contains('is-active')).toBe(true);

    document.dispatchEvent(new CustomEvent('htmx:abort', { detail }));
    expect(bar.classList.contains('is-active')).toBe(false);
    expect(bar.classList.contains('is-error')).toBe(false);
  });

  it('stale older request cannot dismiss a newer active navigation', () => {
    const detail1 = { boosted: true, target: document.getElementById('main-content') };
    const detail2 = { boosted: true, target: document.getElementById('main-content') };

    // Request 1 starts
    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', { detail: detail1 }));
    expect(bar.classList.contains('is-active')).toBe(true);

    // Advance 100ms, Request 2 starts (e.g. user clicked another link)
    vi.advanceTimersByTime(100);
    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', { detail: detail2 }));

    // Stale Request 1 finishes now
    document.dispatchEvent(new CustomEvent('htmx:afterSwap', { detail: detail1 }));

    // Progress bar must NOT be dismissed by Request 1; it remains active for Request 2!
    vi.advanceTimersByTime(250);
    expect(bar.classList.contains('is-active')).toBe(true);

    // Now Request 2 finishes
    document.dispatchEvent(new CustomEvent('htmx:afterSwap', { detail: detail2 }));
    vi.advanceTimersByTime(50);
    expect(bar.classList.contains('is-finished')).toBe(true);

    vi.advanceTimersByTime(250);
    expect(bar.classList.contains('is-finished')).toBe(false);
    expect(bar.classList.contains('is-active')).toBe(false);
  });

  it('history restore and popstate cleanly reset the bar', () => {
    const detail = { boosted: true, target: document.getElementById('main-content') };
    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', { detail }));
    expect(bar.classList.contains('is-active')).toBe(true);

    document.dispatchEvent(new CustomEvent('htmx:historyRestore'));
    expect(bar.classList.contains('is-active')).toBe(false);
    expect(bar.classList.contains('is-loading')).toBe(false);
  });

  it('allows swap and updates history on 404 boosted navigation', () => {
    const pushStateSpy = vi.spyOn(window.history, 'pushState');
    const detail = {
      boosted: true,
      target: document.getElementById('main-content'),
      xhr: { status: 404 },
      pathInfo: { requestPath: '/threads/missing-thread-999' },
      shouldSwap: false,
      isError: true,
    };

    document.dispatchEvent(new CustomEvent('htmx:beforeSwap', { detail }));

    expect(detail.shouldSwap).toBe(true);
    expect(detail.isError).toBe(false);
    expect(pushStateSpy).toHaveBeenCalledWith({}, '', '/threads/missing-thread-999');
  });

  it('allows swap and updates history on 403 boosted navigation', () => {
    const pushStateSpy = vi.spyOn(window.history, 'pushState');
    const detail = {
      boosted: true,
      target: document.getElementById('main-content'),
      xhr: { status: 403 },
      pathInfo: { requestPath: '/threads/private-thread-100' },
      shouldSwap: false,
      isError: true,
    };

    document.dispatchEvent(new CustomEvent('htmx:beforeSwap', { detail }));

    expect(detail.shouldSwap).toBe(true);
    expect(detail.isError).toBe(false);
    expect(pushStateSpy).toHaveBeenCalledWith({}, '', '/threads/private-thread-100');
  });

  it('triggers SweetAlert2 toast notification on 500 server error', () => {
    window.Swal = { fire: vi.fn() };
    const configMeta = document.createElement('div');
    configMeta.setAttribute('data-swal-config', '');
    configMeta.dataset.swalReportFail = 'Internal Server Error';
    document.body.appendChild(configMeta);

    const detail = {
      boosted: true,
      target: document.getElementById('main-content'),
      xhr: { status: 500 },
    };

    document.dispatchEvent(new CustomEvent('htmx:responseError', { detail }));

    expect(window.Swal.fire).toHaveBeenCalledWith(expect.objectContaining({
      icon: 'error',
      title: 'Internal Server Error',
      toast: true,
    }));
  });
});
