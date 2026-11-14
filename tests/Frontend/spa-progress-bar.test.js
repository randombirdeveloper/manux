import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import { setupProgressBar } from '../../themes/default/assets/js/core/app.js';
import { abortError, htmxEvent, makeCtx } from './helpers/htmx-ctx.js';

const dispatch = (name, ctx, extra) => {
  const event = htmxEvent(name, ctx, extra);
  document.dispatchEvent(event);
  return event;
};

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

    dispatch('htmx:before:request', makeCtx());

    expect(bar.classList.contains('is-active')).toBe(true);
    expect(bar.classList.contains('is-loading')).toBe(false);

    vi.advanceTimersByTime(100);
    expect(bar.classList.contains('is-active')).toBe(true);
    expect(bar.classList.contains('is-loading')).toBe(false);

    vi.advanceTimersByTime(100);
    expect(bar.classList.contains('is-loading')).toBe(true);
  });

  it('does NOT trigger on component or notification requests', () => {
    dispatch('htmx:before:request', makeCtx({ boosted: false, target: document.getElementById('notification-drawer') }));

    expect(bar.classList.contains('is-active')).toBe(false);
    expect(bar.classList.contains('is-loading')).toBe(false);

    vi.advanceTimersByTime(300);
    expect(bar.classList.contains('is-active')).toBe(false);
  });

  it('maintains visibility for at least 200ms even on fast transitions', () => {
    const ctx = makeCtx();

    dispatch('htmx:before:request', ctx);
    expect(bar.classList.contains('is-active')).toBe(true);

    vi.advanceTimersByTime(50);
    dispatch('htmx:before:swap', ctx);
    dispatch('htmx:after:swap', ctx);
    document.dispatchEvent(new CustomEvent('app:pageReady', { detail: { navigationId: ctx.navigationId } }));

    expect(bar.classList.contains('is-finished')).toBe(false);

    vi.advanceTimersByTime(150);
    expect(bar.classList.contains('is-finished')).toBe(true);

    vi.advanceTimersByTime(250);
    expect(bar.classList.contains('is-active')).toBe(false);
    expect(bar.classList.contains('is-finished')).toBe(false);
  });

  it('shows red error state on HTTP error and clears after 500ms without getting stuck', () => {
    const ctx = makeCtx({ method: 'POST', status: 422 });

    dispatch('htmx:before:request', ctx);
    expect(bar.classList.contains('is-active')).toBe(true);

    dispatch('htmx:response:error', ctx);

    expect(bar.classList.contains('is-error')).toBe(true);
    expect(bar.classList.contains('is-active')).toBe(false);

    vi.advanceTimersByTime(400);
    expect(bar.classList.contains('is-error')).toBe(true);

    vi.advanceTimersByTime(150);
    expect(bar.classList.contains('is-error')).toBe(false);
  });

  it('request superseded by a newer navigation resets the bar without error state', () => {
    const ctx = makeCtx();
    ctx.superseded = true;

    dispatch('htmx:before:request', ctx);
    expect(bar.classList.contains('is-active')).toBe(true);

    dispatch('htmx:error', ctx, { error: abortError() });

    expect(bar.classList.contains('is-active')).toBe(false);
    expect(bar.classList.contains('is-error')).toBe(false);
  });

  it('stale older request cannot dismiss a newer active navigation', () => {
    const ctx1 = makeCtx();
    const ctx2 = makeCtx();

    dispatch('htmx:before:request', ctx1);
    expect(bar.classList.contains('is-active')).toBe(true);

    vi.advanceTimersByTime(100);
    dispatch('htmx:before:request', ctx2);

    dispatch('htmx:after:swap', ctx1);

    vi.advanceTimersByTime(250);
    expect(bar.classList.contains('is-active')).toBe(true);

    dispatch('htmx:after:swap', ctx2);
    document.dispatchEvent(new CustomEvent('app:pageReady', { detail: { navigationId: ctx2.navigationId } }));
    vi.advanceTimersByTime(50);
    expect(bar.classList.contains('is-finished')).toBe(true);

    vi.advanceTimersByTime(250);
    expect(bar.classList.contains('is-finished')).toBe(false);
    expect(bar.classList.contains('is-active')).toBe(false);
  });

  it('rejects stale pageReady before changing loader or pending visibility', () => {
    const ctx1 = makeCtx();
    const ctx2 = makeCtx();

    dispatch('htmx:before:request', ctx1);
    dispatch('htmx:before:request', ctx2);
    dispatch('htmx:after:swap', ctx2);
    document.dispatchEvent(new CustomEvent('app:pageReady', { detail: { navigationId: ctx1.navigationId } }));

    expect(document.body.classList.contains('is-page-assets-pending')).toBe(true);
    expect(document.getElementById('main-content').classList.contains('page-content-pending')).toBe(true);
    expect(document.getElementById('spa-center-loader').classList.contains('is-visible')).toBe(true);

    document.dispatchEvent(new CustomEvent('app:pageReady', { detail: { navigationId: ctx2.navigationId } }));

    expect(document.body.classList.contains('is-page-assets-pending')).toBe(false);
    expect(document.getElementById('main-content').classList.contains('page-content-pending')).toBe(false);
    expect(document.getElementById('spa-center-loader').classList.contains('is-visible')).toBe(false);
  });

  it('does not expose content when a history event interrupts an active navigation', () => {
    dispatch('htmx:before:request', makeCtx());
    expect(bar.classList.contains('is-active')).toBe(true);

    document.dispatchEvent(new CustomEvent('app:historyRestored'));
    expect(bar.classList.contains('is-active')).toBe(true);
  });

  it.each([403, 404])('lets htmx swap the %i response of a boosted navigation', (status) => {
    const ctx = makeCtx({ status, url: '/threads/missing-thread-999' });

    const event = dispatch('htmx:before:swap', ctx);

    expect(event.defaultPrevented).toBe(false);
  });

  it('triggers SweetAlert2 toast notification on 500 server error', () => {
    window.Swal = { fire: vi.fn() };
    const configMeta = document.createElement('div');
    configMeta.setAttribute('data-swal-config', '');
    configMeta.dataset.swalReportFail = 'Internal Server Error';
    document.body.appendChild(configMeta);

    dispatch('htmx:response:error', makeCtx({ method: 'POST', status: 500 }));

    expect(window.Swal.fire).toHaveBeenCalledWith(expect.objectContaining({
      icon: 'error',
      title: 'Internal Server Error',
      toast: true,
    }));
  });

  it('stale older request abort cannot dismiss a newer active navigation', () => {
    const ctx1 = makeCtx();
    const ctx2 = makeCtx();

    dispatch('htmx:before:request', ctx1);
    expect(bar.classList.contains('is-active')).toBe(true);

    vi.advanceTimersByTime(50);
    dispatch('htmx:before:request', ctx2);
    expect(bar.classList.contains('is-active')).toBe(true);

    ctx1.superseded = true;
    dispatch('htmx:error', ctx1, { error: abortError() });
    expect(bar.classList.contains('is-active')).toBe(true);

    dispatch('htmx:after:swap', ctx2);
    document.dispatchEvent(new CustomEvent('app:pageReady', { detail: { navigationId: ctx2.navigationId } }));
    vi.advanceTimersByTime(200);
    expect(bar.classList.contains('is-finished')).toBe(true);

    vi.advanceTimersByTime(250);
    expect(bar.classList.contains('is-active')).toBe(false);
  });

  it('superseded request beforeSwap does not swap and leaves active bar intact', () => {
    const ctx1 = makeCtx();
    const ctx2 = makeCtx();

    dispatch('htmx:before:request', ctx1);
    dispatch('htmx:before:request', ctx2);

    expect(dispatch('htmx:before:swap', ctx1).defaultPrevented).toBe(true);

    expect(dispatch('htmx:before:swap', ctx2).defaultPrevented).toBe(false);
    expect(bar.classList.contains('is-swapping')).toBe(true);
  });
});
