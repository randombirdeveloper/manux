import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import NavigationAssetManager from '../../themes/default/assets/js/core/asset-manager.js';

describe('NavigationAssetManager Contract and Lifecycle', () => {
  beforeEach(() => {
    document.head.innerHTML = '';
    document.body.innerHTML = '';
    NavigationAssetManager.clearLoadedState();
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it('parses navigation-assets JSON manifest from root or document', () => {
    const script = document.createElement('script');
    script.id = 'navigation-assets';
    script.type = 'application/json';
    script.textContent = JSON.stringify({
      scope: 'forum',
      styles: [{ handle: 'theme_core', id: 'style-theme_core', url: '/css/style.css', attributes: {} }],
      scripts: [{ handle: 'theme_app_js', id: 'script-theme_app_js', url: '/js/app.js', type: 'module' }],
    });
    document.head.appendChild(script);

    const manifest = NavigationAssetManager.parseManifest(document);
    expect(manifest).not.toBeNull();
    expect(manifest.scope).toBe('forum');
    expect(manifest.styles.length).toBe(1);
    expect(manifest.scripts.length).toBe(1);
  });

  it('synchronizes and reorders stylesheets according to manifest order', async () => {
    const link1 = document.createElement('link');
    link1.rel = 'stylesheet';
    link1.id = 'style-theme_core';
    link1.href = '/css/style.css';
    link1.dataset.navigationManaged = 'true';
    document.head.appendChild(link1);

    const link2 = document.createElement('link');
    link2.rel = 'stylesheet';
    link2.id = 'style-profile_css';
    link2.href = '/css/profile.css';
    link2.dataset.navigationManaged = 'true';
    document.head.appendChild(link2);

    const manifestStyles = [
      { handle: 'theme_critical', id: 'style-theme_critical', url: '/css/critical.css', attributes: {} },
      { handle: 'theme_core', id: 'style-theme_core', url: '/css/style.css', attributes: {} },
      { handle: 'leaderboard_css', id: 'style-leaderboard_css', url: '/css/leaderboard.css', attributes: {} },
    ];

    const syncPromise = NavigationAssetManager.syncStylesheets(manifestStyles, '/leaderboard', 0);

    const newlyAdded = Array.from(document.head.querySelectorAll('link[rel="stylesheet"]')).filter(
      (l) => l.id === 'style-theme_critical' || l.id === 'style-leaderboard_css'
    );
    newlyAdded.forEach((l) => {
      if (typeof l.onload === 'function') l.onload();
    });

    await syncPromise;

    expect(document.getElementById('style-profile_css')).toBeNull();
    expect(document.getElementById('style-theme_critical')).not.toBeNull();
    expect(document.getElementById('style-theme_core')).not.toBeNull();
    expect(document.getElementById('style-leaderboard_css')).not.toBeNull();

    const currentLinks = Array.from(document.head.querySelectorAll('link[rel="stylesheet"][id]'));
    expect(currentLinks.map((l) => l.id)).toEqual([
      'style-theme_critical',
      'style-theme_core',
      'style-leaderboard_css',
    ]);
  });

  it('does not remove stylesheets outside navigation asset ownership', async () => {
    const runtimeStyle = document.createElement('link');
    runtimeStyle.rel = 'stylesheet';
    runtimeStyle.id = 'plugin-runtime-style';
    runtimeStyle.href = '/plugins/runtime.css';
    document.head.appendChild(runtimeStyle);

    await NavigationAssetManager.syncStylesheets([], '/next', 0);

    expect(document.getElementById('plugin-runtime-style')).toBe(runtimeStyle);
  });

  it('does not emit initial readiness with a newer navigation id', async () => {
    const readyEvents = [];
    const onReady = (event) => readyEvents.push(event.detail);
    document.addEventListener('app:pageReady', onReady);
    document.body.innerHTML = '<main id="main-content"></main>';

    NavigationAssetManager.init();
    const navigationId = NavigationAssetManager.triggerBeforePageChange('/next', document.body);
    await new Promise((resolve) => setTimeout(resolve, 300));

    expect(readyEvents.some((event) => event.transitionType === 'initial' && event.navigationId === navigationId)).toBe(false);
    document.removeEventListener('app:pageReady', onReady);
  });

  it('keeps the current stylesheet active until its replacement loads', async () => {
    const current = document.createElement('link');
    current.rel = 'stylesheet';
    current.id = 'style-theme_critical';
    current.href = '/css/critical-old.css';
    document.head.appendChild(current);

    const syncPromise = NavigationAssetManager.syncStylesheets([
      { handle: 'theme_critical', id: 'style-theme_critical', url: '/css/critical-new.css', attributes: {} },
    ], '/next', 0);

    const pending = document.querySelector('link[id^="style-theme_critical--pending-"]');
    expect(pending).not.toBeNull();
    expect(document.getElementById('style-theme_critical')).toBe(current);

    pending.onload();
    await syncPromise;

    const replacement = document.getElementById('style-theme_critical');
    expect(replacement).not.toBe(current);
    expect(replacement.href).toContain('/css/critical-new.css');
    expect(current.isConnected).toBe(false);
  });

  it('loads external JS files once per session in sequential order', async () => {
    const manifestScripts = [
      { handle: 'theme_app_js', id: 'script-theme_app_js', url: '/js/app.js', type: 'module', attributes: {} },
      { handle: 'theme_leaderboard_js', id: 'script-theme_leaderboard_js', url: '/js/leaderboard.js', type: 'module', attributes: {} },
    ];

    const syncPromise = NavigationAssetManager.syncScripts(manifestScripts, '/leaderboard', 0);

    await new Promise((r) => setTimeout(r, 10));

    let scriptApp = document.getElementById('script-theme_app_js');
    expect(scriptApp).not.toBeNull();
    if (scriptApp && typeof scriptApp.onload === 'function') {
      scriptApp.onload();
    }

    await new Promise((r) => setTimeout(r, 10));

    let scriptLeaderboard = document.getElementById('script-theme_leaderboard_js');
    expect(scriptLeaderboard).not.toBeNull();
    if (scriptLeaderboard && typeof scriptLeaderboard.onload === 'function') {
      scriptLeaderboard.onload();
    }

    await syncPromise;

    const loaded = NavigationAssetManager.getLoadedScripts();
    expect(loaded.handles).toContain('theme_app_js');
    expect(loaded.handles).toContain('theme_leaderboard_js');

    const secondSyncPromise = NavigationAssetManager.syncScripts(manifestScripts, '/leaderboard', 0);
    await secondSyncPromise;

    expect(document.querySelectorAll('#script-theme_app_js').length).toBe(1);
    expect(document.querySelectorAll('#script-theme_leaderboard_js').length).toBe(1);
  });

  it('triggers app:beforePageChange and app:pageReady lifecycle events in transition flow', async () => {
    const beforeChangeSpy = vi.fn();
    const pageReadySpy = vi.fn();

    document.addEventListener('app:beforePageChange', beforeChangeSpy);
    document.addEventListener('app:pageReady', pageReadySpy);

    const mainContent = document.createElement('main');
    mainContent.id = 'main-content';
    document.body.appendChild(mainContent);

    const script = document.createElement('script');
    script.id = 'navigation-assets';
    script.type = 'application/json';
    script.textContent = JSON.stringify({
      scope: 'forum',
      styles: [{ handle: 'theme_core', id: 'style-theme_core', url: '/css/style.css', attributes: {} }],
      scripts: [{ handle: 'theme_app_js', id: 'script-theme_app_js', url: '/js/app.js', type: 'module' }],
    });
    document.head.appendChild(script);

    NavigationAssetManager.init();

    await new Promise((r) => setTimeout(r, 300));

    expect(pageReadySpy).toHaveBeenCalledWith(
      expect.objectContaining({
        detail: expect.objectContaining({
          transitionType: 'initial',
        }),
      })
    );

    const beforeReqEvent = new CustomEvent('htmx:beforeRequest', {
      bubbles: true,
      detail: {
        boosted: true,
        target: mainContent,
        pathInfo: { requestPath: '/threads/1' },
      },
    });
    document.dispatchEvent(beforeReqEvent);

    expect(beforeChangeSpy).toHaveBeenCalledWith(
      expect.objectContaining({
        detail: expect.objectContaining({
          targetUrl: '/threads/1',
          rootElement: mainContent,
        }),
      })
    );

    const transitionPromise = NavigationAssetManager.handlePageTransition(mainContent, '/threads/1', 'htmx');

    await new Promise((r) => setTimeout(r, 10));
    const appLink = document.getElementById('style-theme_core');
    if (appLink && typeof appLink.onload === 'function') {
      appLink.onload();
    }
    const appScript = document.getElementById('script-theme_app_js');
    if (appScript && typeof appScript.onload === 'function') {
      appScript.onload();
    }

    await transitionPromise;

    expect(pageReadySpy).toHaveBeenLastCalledWith(
      expect.objectContaining({
        detail: expect.objectContaining({
          targetUrl: '/threads/1',
          transitionType: 'htmx',
        }),
      })
    );
  });

  it('falls back to window.location.href on asset load error', async () => {
    const originalLocation = window.location;
    delete window.location;
    window.location = { href: 'http://localhost/old', assign: vi.fn() };
    document.body.classList.add('is-page-transitioning', 'is-page-assets-pending');
    const mainContent = document.createElement('main');
    mainContent.id = 'main-content';
    mainContent.classList.add('page-content-pending');
    document.body.appendChild(mainContent);

    const manifestStyles = [
      { handle: 'broken_css', id: 'style-broken_css', url: '/css/broken.css', attributes: {} },
    ];

    const syncPromise = NavigationAssetManager.syncStylesheets(manifestStyles, '/broken-page', 0);

    await new Promise((r) => setTimeout(r, 10));
    const brokenLink = document.getElementById('style-broken_css');
    expect(brokenLink).not.toBeNull();
    if (brokenLink && typeof brokenLink.onerror === 'function') {
      brokenLink.onerror();
    }

    await expect(syncPromise).rejects.toThrow();

    NavigationAssetManager.handleAssetLoadError('/broken-page', new Error('Failed to load'));
    expect(window.location.href).toBe('/broken-page');
    expect(document.body.classList.contains('is-page-assets-pending')).toBe(true);
    expect(mainContent.classList.contains('page-content-pending')).toBe(true);

    window.location = originalLocation;
  });

  it('handles race conditions by superseding stale older navigations', async () => {
    const pageReadySpy = vi.fn();
    document.addEventListener('app:pageReady', pageReadySpy);

    const manifest1 = {
      scope: 'forum',
      styles: [{ handle: 'style1', id: 'style-1', url: '/css/1.css' }],
      scripts: [{ handle: 'script1', id: 'script-1', url: '/js/1.js' }],
    };

    const nav1Id = NavigationAssetManager.triggerBeforePageChange('/page1', document.body);
    const nav2Id = NavigationAssetManager.triggerBeforePageChange('/page2', document.body);
    expect(nav2Id).toBeGreaterThan(nav1Id);

    const scriptTag = document.createElement('script');
    scriptTag.id = 'navigation-assets';
    scriptTag.type = 'application/json';
    scriptTag.textContent = JSON.stringify(manifest1);
    document.head.appendChild(scriptTag);

    const transition1 = NavigationAssetManager.handlePageTransition(document.body, '/page1', 'htmx', nav1Id);
    await transition1;

    const calledForPage1 = pageReadySpy.mock.calls.some(
      (c) => c[0].detail && c[0].detail.targetUrl === '/page1'
    );
    expect(calledForPage1).toBe(false);
  });

  it('handles htmx:historyRestore cleanly with history transitionType', async () => {
    const pageReadySpy = vi.fn();
    document.addEventListener('app:pageReady', pageReadySpy);

    const scriptTag = document.createElement('script');
    scriptTag.id = 'navigation-assets';
    scriptTag.type = 'application/json';
    scriptTag.textContent = JSON.stringify({
      scope: 'forum',
      styles: [{ handle: 'theme_core', id: 'style-theme_core', url: '/css/style.css' }],
      scripts: [],
    });
    document.head.appendChild(scriptTag);

    document.dispatchEvent(new CustomEvent('htmx:historyRestore'));

    const link = document.querySelector('link[id^="style-theme_core"]');
    if (link && typeof link.onload === 'function') {
      link.onload();
    }

    await new Promise((r) => setTimeout(r, 300));

    expect(pageReadySpy).toHaveBeenLastCalledWith(
      expect.objectContaining({
        detail: expect.objectContaining({
          transitionType: 'history',
        }),
      })
    );
  });

  it('preserves type="module" on dynamically loaded scripts', async () => {
    const manifestScripts = [
      { handle: 'test_module_js', id: 'script-test_module_js', url: '/js/test-module.js', type: 'module', attributes: {} },
    ];

    const syncPromise = NavigationAssetManager.syncScripts(manifestScripts, '/test', 0);
    await new Promise((r) => setTimeout(r, 10));

    const script = document.getElementById('script-test_module_js');
    expect(script).not.toBeNull();
    expect(script.type).toBe('module');

    if (script && typeof script.onload === 'function') {
      script.onload();
    }
    await syncPromise;

    const loaded = NavigationAssetManager.getLoadedScripts();
    expect(loaded.handles).toContain('test_module_js');
  });

  it('preserves script type from attributes object fallback', async () => {
    const manifestScripts = [
      { handle: 'test_attr_module_js', id: 'script-test_attr_module_js', url: '/js/test-attr-module.js', attributes: { type: 'module', 'hx-preserve': 'true' } },
    ];

    const syncPromise = NavigationAssetManager.syncScripts(manifestScripts, '/test-attr', 0);
    await new Promise((r) => setTimeout(r, 10));

    const script = document.getElementById('script-test_attr_module_js');
    expect(script).not.toBeNull();
    expect(script.type).toBe('module');
    expect(script.getAttribute('hx-preserve')).toBe('true');

    if (script && typeof script.onload === 'function') {
      script.onload();
    }
    await syncPromise;
  });

  it('aborts previous GET navigation when a new boosted GET navigation starts', () => {
    NavigationAssetManager.init();

    const mainContent = document.createElement('main');
    mainContent.id = 'main-content';
    document.body.appendChild(mainContent);

    const abortSpy1 = vi.fn();
    const xhr1 = { abort: abortSpy1, readyState: 1 };

    const event1 = new CustomEvent('htmx:beforeRequest', {
      bubbles: true,
      detail: {
        boosted: true,
        target: mainContent,
        verb: 'get',
        xhr: xhr1,
        pathInfo: { requestPath: '/threads/1' },
      },
    });
    document.dispatchEvent(event1);

    expect(abortSpy1).not.toHaveBeenCalled();

    const abortSpy2 = vi.fn();
    const xhr2 = { abort: abortSpy2, readyState: 1 };

    const event2 = new CustomEvent('htmx:beforeRequest', {
      bubbles: true,
      detail: {
        boosted: true,
        target: mainContent,
        verb: 'get',
        xhr: xhr2,
        pathInfo: { requestPath: '/threads/2' },
      },
    });
    document.dispatchEvent(event2);

    expect(abortSpy1).toHaveBeenCalledTimes(1);
    expect(abortSpy2).not.toHaveBeenCalled();
  });

  it('does NOT abort POST/PUT/DELETE or non-page component requests', () => {
    NavigationAssetManager.init();

    const mainContent = document.createElement('main');
    mainContent.id = 'main-content';
    document.body.appendChild(mainContent);

    const abortSpyGet = vi.fn();
    const xhrGet = { abort: abortSpyGet };

    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', {
      bubbles: true,
      detail: {
        boosted: true,
        target: mainContent,
        verb: 'get',
        xhr: xhrGet,
        pathInfo: { requestPath: '/threads/1' },
      },
    }));

    const abortSpyPost = vi.fn();
    const xhrPost = { abort: abortSpyPost };

    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', {
      bubbles: true,
      detail: {
        boosted: false,
        target: mainContent,
        verb: 'post',
        xhr: xhrPost,
        pathInfo: { requestPath: '/api/like' },
      },
    }));

    expect(abortSpyGet).not.toHaveBeenCalled();
    expect(abortSpyPost).not.toHaveBeenCalled();

    const componentDiv = document.createElement('div');
    componentDiv.id = 'dropdown-menu';
    document.body.appendChild(componentDiv);

    const abortSpyComponent = vi.fn();
    const xhrComponent = { abort: abortSpyComponent };

    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', {
      bubbles: true,
      detail: {
        boosted: false,
        target: componentDiv,
        verb: 'get',
        xhr: xhrComponent,
        pathInfo: { requestPath: '/api/notifications' },
        elt: document.createElement('button'),
      },
    }));

    expect(abortSpyGet).not.toHaveBeenCalled();
  });

  it('prevents DOM swap in htmx:beforeSwap for superseded stale requests and allows latest', () => {
    NavigationAssetManager.init();

    const mainContent = document.createElement('main');
    mainContent.id = 'main-content';
    document.body.appendChild(mainContent);

    const xhr1 = { abort: vi.fn() };
    const detail1 = {
      boosted: true,
      target: mainContent,
      verb: 'get',
      xhr: xhr1,
      pathInfo: { requestPath: '/page-1' },
      shouldSwap: true,
    };
    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', { bubbles: true, detail: detail1 }));

    const xhr2 = { abort: vi.fn() };
    const detail2 = {
      boosted: true,
      target: mainContent,
      verb: 'get',
      xhr: xhr2,
      pathInfo: { requestPath: '/page-2' },
      shouldSwap: true,
    };
    document.dispatchEvent(new CustomEvent('htmx:beforeRequest', { bubbles: true, detail: detail2 }));

    document.dispatchEvent(new CustomEvent('htmx:beforeSwap', { bubbles: true, detail: detail1 }));
    expect(detail1.shouldSwap).toBe(false);

    document.dispatchEvent(new CustomEvent('htmx:beforeSwap', { bubbles: true, detail: detail2 }));
    expect(detail2.shouldSwap).toBe(true);
  });
});
