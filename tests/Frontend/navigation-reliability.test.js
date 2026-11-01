import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import NavigationAssetManager from '../../themes/default/assets/js/core/asset-manager.js';
import { setupProgressBar } from '../../themes/default/assets/js/core/app.js';

const buildMain = () => {
  document.body.innerHTML = `
    <div id="spa-progress-bar" class="spa-progress-bar"></div>
    <main id="main-content" class="site-main"><div id="content">Initial</div></main>
  `;
  return document.getElementById('main-content');
};

describe('Navigation reliability', () => {
  let mainEl;

  beforeEach(() => {
    document.head.innerHTML = '';
    mainEl = buildMain();
    NavigationAssetManager.clearLoadedState();
    delete window.preparePageForCommit;
  });

  afterEach(() => {
    vi.useRealTimers();
    vi.restoreAllMocks();
    delete window.preparePageForCommit;
  });

  it('reveals the page even when preparePageForCommit throws', async () => {
    const consoleSpy = vi.spyOn(console, 'error').mockImplementation(() => undefined);
    const pageReady = vi.fn();
    document.addEventListener('app:pageReady', pageReady);
    window.preparePageForCommit = vi.fn().mockRejectedValue(new Error('mount failed'));
    mainEl.classList.add('page-content-pending');

    await NavigationAssetManager.handlePageTransition(mainEl, '/next', 'htmx', 0, '');

    expect(pageReady).toHaveBeenCalledTimes(1);
    expect(mainEl.classList.contains('page-content-pending')).toBe(false);
    expect(consoleSpy).toHaveBeenCalled();
    document.removeEventListener('app:pageReady', pageReady);
  });

  it('does not wait forever for a DOM that keeps mutating', async () => {
    vi.useFakeTimers();
    const mutator = setInterval(() => {
      mainEl.appendChild(document.createElement('span'));
    }, 2);

    const ready = NavigationAssetManager.waitForVisualReadiness(mainEl, 0).then(() => true);
    await vi.advanceTimersByTimeAsync(400);
    clearInterval(mutator);

    await expect(ready).resolves.toBe(true);
  });

  it('force-reveals pending content when the transition never completes', async () => {
    vi.useFakeTimers();
    NavigationAssetManager.init();
    window.preparePageForCommit = vi.fn(() => new Promise(() => undefined));
    mainEl.classList.add('page-content-pending');

    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', {
      detail: { boosted: true, target: mainEl, verb: 'get', pathInfo: { requestPath: '/stuck' } },
    }));
    document.dispatchEvent(new CustomEvent('htmx:afterSwap', {
      detail: { boosted: true, target: mainEl, verb: 'get', pathInfo: { requestPath: '/stuck' }, xhr: { responseText: '' } },
    }));
    expect(mainEl.classList.contains('page-content-pending')).toBe(true);

    await vi.advanceTimersByTimeAsync(13000);

    expect(mainEl.classList.contains('page-content-pending')).toBe(false);
  });

  it('keeps the current page visible while a boosted request is in flight', () => {
    setupProgressBar();
    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', {
      detail: { boosted: true, target: mainEl },
    }));

    expect(document.body.classList.contains('is-page-transitioning')).toBe(true);
    expect(mainEl.classList.contains('page-content-pending')).toBe(false);
    expect(document.body.classList.contains('is-page-assets-pending')).toBe(false);
  });

  it('ignores errors coming from a request superseded by a newer navigation', () => {
    vi.useFakeTimers();
    setupProgressBar();
    const bar = document.getElementById('spa-progress-bar');
    const abortedXhr = { status: 0 };
    const newerXhr = { status: 0 };

    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', { detail: { boosted: true, target: mainEl, xhr: abortedXhr } }));
    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', { detail: { boosted: true, target: mainEl, xhr: newerXhr } }));

    document.dispatchEvent(new CustomEvent('htmx:afterRequest', { detail: { boosted: true, target: mainEl, xhr: abortedXhr, successful: false } }));

    expect(bar.classList.contains('is-error')).toBe(false);
    expect(bar.classList.contains('is-active')).toBe(true);
    expect(document.body.classList.contains('is-page-transitioning')).toBe(true);
  });

  it('applies a bounded timeout only to boosted GET page navigations', () => {
    const boosted = new CustomEvent('htmx:configRequest', {
      detail: { headers: { 'HX-Boosted': 'true' }, verb: 'get' },
    });
    document.dispatchEvent(boosted);
    expect(boosted.detail.timeout).toBe(15000);

    const post = new CustomEvent('htmx:configRequest', {
      detail: { headers: { 'HX-Boosted': 'true' }, verb: 'post' },
    });
    document.dispatchEvent(post);
    expect(post.detail.timeout).toBeUndefined();

    const component = new CustomEvent('htmx:configRequest', {
      detail: { headers: {}, verb: 'get' },
    });
    document.dispatchEvent(component);
    expect(component.detail.timeout).toBeUndefined();
  });
});
