import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import NavigationAssetManager from '../../themes/default/assets/js/core/asset-manager.js';
import { setupProgressBar } from '../../themes/default/assets/js/core/progress-bar.js';
import { resetNavigationInteractionState, setNavigationBusy } from '../../themes/default/assets/js/core/interaction-state.js';

describe('Admin Navigation Contract and Unified Lifecycle', () => {
  let bar;
  let centerLoader;
  let mainContent;

  beforeEach(() => {
    vi.useFakeTimers();
    document.head.innerHTML = '';
    document.body.innerHTML = `
      <div id="spa-progress-bar" class="spa-progress-bar" hx-preserve="true"></div>
      <div id="spa-center-loader" class="spa-center-loader" data-loading-text="Loading"></div>
      <main id="main-content" class="site-main">
        <div>Forum Home Content</div>
      </main>
      <div id="sidebar-backdrop" class="modal-backdrop is-open"></div>
      <div id="mobile-nav-menu"></div>
      <div class="dropdown is-active"></div>
      <a id="admin-link" href="/admin" hx-boost="false" data-full-navigation="true">Admin CP</a>
    `;
    bar = document.getElementById('spa-progress-bar');
    centerLoader = document.getElementById('spa-center-loader');
    mainContent = document.getElementById('main-content');
    window.scrollTo = vi.fn();
    window.location = { href: 'http://localhost/forum', origin: 'http://localhost', pathname: '/forum' };

    NavigationAssetManager.clearLoadedState();
    setupProgressBar();
  });

  afterEach(() => {
    vi.restoreAllMocks();
    vi.clearAllTimers();
  });

  it('unifies navigationId across htmx request, beforePageChange, and pageReady', async () => {
    const beforeChangeCalls = [];
    const pageReadyCalls = [];

    document.addEventListener('app:beforePageChange', (e) => beforeChangeCalls.push(e.detail));
    document.addEventListener('app:pageReady', (e) => pageReadyCalls.push(e.detail));

    const requestDetail = {
      boosted: true,
      target: mainContent,
      pathInfo: { requestPath: '/threads/100' },
    };

    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', { bubbles: true, detail: requestDetail }));

    expect(requestDetail.__navigationId).toBeDefined();
    expect(requestDetail.__navigationId).toBeGreaterThan(0);
    expect(beforeChangeCalls.length).toBe(1);
    expect(beforeChangeCalls[0].navigationId).toBe(requestDetail.__navigationId);
    expect(beforeChangeCalls[0].targetUrl).toBe('/threads/100');
    expect(beforeChangeCalls[0].rootElement).toBe(mainContent);

    document.dispatchEvent(new CustomEvent('htmx:beforeSwap', { bubbles: true, detail: requestDetail }));
    document.dispatchEvent(new CustomEvent('htmx:afterSwap', { bubbles: true, detail: requestDetail }));

    await vi.advanceTimersByTimeAsync(300);
    await Promise.resolve();

    const transitionReady = pageReadyCalls.find((c) => c.transitionType === 'htmx');
    expect(transitionReady).toBeDefined();
    expect(transitionReady.navigationId).toBe(requestDetail.__navigationId);
    expect(transitionReady.targetUrl).toBe('/threads/100');
    expect(transitionReady.rootElement).toBe(mainContent);
  });

  it('keeps progress bar and center loader active through htmx:afterSettle and closes only on app:pageReady', () => {
    const scriptTag = document.createElement('script');
    scriptTag.id = 'navigation-assets';
    scriptTag.type = 'application/json';
    scriptTag.textContent = JSON.stringify({
      scope: 'forum',
      styles: [{ handle: 'delayed_css', id: 'style-delayed_css', url: '/css/delayed.css' }],
      scripts: [],
    });
    mainContent.appendChild(scriptTag);

    const requestDetail = {
      boosted: true,
      target: mainContent,
      pathInfo: { requestPath: '/threads/delayed-assets' },
    };

    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', { bubbles: true, detail: requestDetail }));
    expect(bar.classList.contains('is-active')).toBe(true);

    vi.advanceTimersByTime(160);
    expect(centerLoader.classList.contains('is-visible')).toBe(true);

    vi.advanceTimersByTime(60);
    expect(bar.classList.contains('is-loading')).toBe(true);

    document.dispatchEvent(new CustomEvent('htmx:beforeSwap', { bubbles: true, detail: requestDetail }));
    document.dispatchEvent(new CustomEvent('htmx:afterSwap', { bubbles: true, detail: requestDetail }));
    document.dispatchEvent(new CustomEvent('htmx:afterSettle', { bubbles: true, detail: requestDetail }));

    expect(bar.classList.contains('is-finished')).toBe(false);
    expect(centerLoader.classList.contains('is-visible')).toBe(true);

    document.dispatchEvent(new CustomEvent('app:pageReady', {
      bubbles: true,
      detail: {
        navigationId: requestDetail.__navigationId,
        targetUrl: '/threads/delayed-assets',
        transitionType: 'htmx',
      },
    }));

    vi.advanceTimersByTime(200);
    expect(bar.classList.contains('is-finished')).toBe(true);
    expect(centerLoader.classList.contains('is-visible')).toBe(false);

    vi.advanceTimersByTime(250);
    expect(bar.classList.contains('is-active')).toBe(false);
  });

  it('treats asset timeout as a controlled error and invokes error fallback without resolving as success', async () => {
    const manifest = {
      scope: 'forum',
      styles: [{ handle: 'timeout_css', id: 'style-timeout_css', url: '/css/slow.css' }],
      scripts: [],
    };

    const scriptTag = document.createElement('script');
    scriptTag.id = 'navigation-assets';
    scriptTag.type = 'application/json';
    scriptTag.textContent = JSON.stringify(manifest);
    document.head.appendChild(scriptTag);

    const errorEventSpy = vi.fn();
    document.addEventListener('app:assetLoadError', errorEventSpy);

    const transitionPromise = NavigationAssetManager.handlePageTransition(mainContent, '/threads/timeout-page', 'htmx', 42);

    await vi.advanceTimersByTimeAsync(10001);

    await transitionPromise;

    expect(errorEventSpy).toHaveBeenCalledWith(
      expect.objectContaining({
        detail: expect.objectContaining({
          targetUrl: '/threads/timeout-page',
        }),
      })
    );
    expect(bar.classList.contains('is-error')).toBe(true);
    expect(centerLoader.classList.contains('is-visible')).toBe(true);
    expect(window.location.href).toBe('/threads/timeout-page');
  });

  it('resets interaction overlays without exposing an active navigation', () => {
    document.body.classList.add('is-page-transitioning', 'overflow-hidden', 'menu-open');
    setNavigationBusy();
    bar.classList.add('is-active', 'is-loading');
    centerLoader.classList.add('is-visible');

    expect(mainContent.getAttribute('aria-busy')).toBe('true');
    expect(document.getElementById('sidebar-backdrop').classList.contains('is-open')).toBe(true);
    expect(document.querySelector('.dropdown').classList.contains('is-active')).toBe(true);

    resetNavigationInteractionState();

    expect(document.body.classList.contains('is-page-transitioning')).toBe(true);
    expect(document.body.classList.contains('overflow-hidden')).toBe(false);
    expect(document.body.classList.contains('menu-open')).toBe(false);
    expect(mainContent.hasAttribute('aria-busy')).toBe(true);
    expect(document.getElementById('sidebar-backdrop').classList.contains('is-open')).toBe(false);
    expect(document.querySelector('.dropdown').classList.contains('is-active')).toBe(false);
    expect(document.getElementById('mobile-nav-menu').classList.contains('hidden')).toBe(true);

    document.dispatchEvent(new CustomEvent('htmx:historyRestore'));

    expect(bar.classList.contains('is-active')).toBe(true);
    expect(centerLoader.classList.contains('is-visible')).toBe(true);
  });
});
