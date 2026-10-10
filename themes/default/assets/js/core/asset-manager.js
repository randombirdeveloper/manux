(function (root, factory) {
  const manager = factory();
  if (typeof window !== 'undefined') {
    window.NavigationAssetManager = manager;
  }
  if (typeof define === 'function' && define.amd) {
    define([], function () {
      return manager;
    });
  } else if (typeof module === 'object' && module.exports) {
    module.exports = manager;
  } else if (root) {
    root.NavigationAssetManager = manager;
  }
  return manager;
})(typeof self !== 'undefined' ? self : this, function () {
  'use strict';

  const loadedScriptUrls = new Set();
  const loadedScriptHandles = new Set();
  const navigationIdsByRequest = new WeakMap();
  let activeNavigationId = 0;
  let activePageXhr = null;
  let isInitialized = false;

  function parseManifest(root) {
    const container = root || (typeof document !== 'undefined' ? document : null);
    if (!container) return null;
    const script =
      (container.querySelector ? container.querySelector('#navigation-assets') : null) ||
      (document.getElementById ? document.getElementById('navigation-assets') : null);
    if (!script || !script.textContent) return null;
    try {
      return JSON.parse(script.textContent);
    } catch {
      return null;
    }
  }

  function getActiveHead() {
    return (typeof document !== 'undefined' && (document.head || document.getElementsByTagName('head')[0])) || null;
  }

  function isSuperseded(navId) {
    return navId !== undefined && navId !== 0 && navId < activeNavigationId;
  }

  function normalizeUrl(url) {
    try {
      return new URL(url, document.baseURI).href;
    } catch {
      return url;
    }
  }

  function applyAttributes(element, attributes) {
    if (!attributes || typeof attributes !== 'object') return;
    Object.entries(attributes).forEach(([key, value]) => {
      if (key !== 'id' && key !== 'href' && key !== 'rel') {
        element.setAttribute(key, String(value));
      }
    });
  }

  function createStylesheet(styleInfo, id) {
    const link = document.createElement('link');
    link.rel = 'stylesheet';
    link.id = id;
    applyAttributes(link, styleInfo.attributes);
    link.href = styleInfo.url;
    return link;
  }

  function syncStylesheets(manifestStyles, targetUrl, navId) {
    if (!Array.isArray(manifestStyles)) {
      return Promise.resolve();
    }

    const head = getActiveHead();
    if (!head) {
      return Promise.resolve();
    }

    const targetStyleMap = new Map();
    manifestStyles.forEach((s) => {
      if (s && s.id) {
        targetStyleMap.set(s.id, s);
      }
    });

    const cssPromises = [];

    manifestStyles.forEach((styleInfo) => {
      if (!styleInfo || !styleInfo.id || !styleInfo.url) return;
      const currentLink = head.querySelector(`link[id="${styleInfo.id}"]`);
      const hasSameUrl = currentLink && normalizeUrl(currentLink.href) === normalizeUrl(styleInfo.url);
      if (hasSameUrl) return;

      const pendingId = currentLink ? `${styleInfo.id}--pending-${navId || activeNavigationId}` : styleInfo.id;
      const nextLink = createStylesheet(styleInfo, pendingId);
      const promise = new Promise((resolve, reject) => {
        const timeout = setTimeout(() => {
          if (currentLink) {
            nextLink.remove();
          }
          resolve();
        }, 4000);

        nextLink.onload = () => {
          clearTimeout(timeout);
          if (isSuperseded(navId)) {
            nextLink.remove();
            resolve();
            return;
          }
          if (currentLink) {
            currentLink.remove();
          }
          nextLink.id = styleInfo.id;
          resolve();
        };

        nextLink.onerror = () => {
          clearTimeout(timeout);
          nextLink.remove();
          reject(new Error(`Failed to load stylesheet: ${styleInfo.url}`));
        };
      });

      head.appendChild(nextLink);
      cssPromises.push(promise);
    });

    return Promise.all(cssPromises).then(() => {
      if (isSuperseded(navId)) return;

      Array.from(head.querySelectorAll('link[rel="stylesheet"][id]')).forEach((link) => {
        if (!link.id.includes('--pending-') && !targetStyleMap.has(link.id)) {
          link.remove();
        }
      });

      manifestStyles.forEach((styleInfo) => {
        if (!styleInfo || !styleInfo.id) return;
        const link = head.querySelector(`link[id="${styleInfo.id}"]`);
        if (link) {
          head.appendChild(link);
        }
      });
    });
  }

  async function syncScripts(manifestScripts, targetUrl, navId) {
    if (!Array.isArray(manifestScripts)) {
      return;
    }

    const head = getActiveHead() || (typeof document !== 'undefined' ? document.body : null);
    if (!head) {
      return;
    }

    for (const scriptInfo of manifestScripts) {
      if (!scriptInfo || !scriptInfo.url) continue;
      if (isSuperseded(navId)) {
        return;
      }

      const url = scriptInfo.url;
      const handle = scriptInfo.handle || '';
      const id = scriptInfo.id || '';

      const alreadyLoaded =
        loadedScriptUrls.has(url) ||
        (handle && loadedScriptHandles.has(handle)) ||
        (id && Boolean(document.getElementById(id))) ||
        Boolean(document.querySelector(`script[src="${url}"]`));

      if (alreadyLoaded) {
        loadedScriptUrls.add(url);
        if (handle) loadedScriptHandles.add(handle);
        continue;
      }

      await new Promise((resolve, reject) => {
        const script = document.createElement('script');
        if (id) script.id = id;
        const scriptType = scriptInfo.type || (scriptInfo.attributes && scriptInfo.attributes.type);
        if (scriptType) script.type = scriptType;
        if (scriptInfo.crossorigin) script.crossOrigin = scriptInfo.crossorigin;
        if (scriptInfo.integrity) script.integrity = scriptInfo.integrity;

        if (scriptInfo.attributes && typeof scriptInfo.attributes === 'object') {
          Object.entries(scriptInfo.attributes).forEach(([k, v]) => {
            if (k !== 'type' && k !== 'crossorigin' && k !== 'integrity') {
              script.setAttribute(k, String(v));
            }
          });
        }

        const timeout = setTimeout(() => {
          loadedScriptUrls.add(url);
          if (handle) loadedScriptHandles.add(handle);
          resolve();
        }, 4000);

        script.onload = () => {
          clearTimeout(timeout);
          loadedScriptUrls.add(url);
          if (handle) loadedScriptHandles.add(handle);
          resolve();
        };

        script.onerror = () => {
          clearTimeout(timeout);
          reject(new Error(`Failed to load script: ${url}`));
        };

        script.src = url;
        head.appendChild(script);
      });
    }
  }

  function handleAssetLoadError(targetUrl, error) {
    if (targetUrl && typeof window !== 'undefined' && window.location) {
      window.location.href = targetUrl;
    }
  }

  function triggerBeforePageChange(targetUrl, rootElement) {
    activeNavigationId += 1;
    const currentNavId = activeNavigationId;
    if (typeof document !== 'undefined') {
      const root = rootElement || document.getElementById('main-content') || document.body;
      document.dispatchEvent(
        new CustomEvent('app:beforePageChange', {
          bubbles: true,
          detail: {
            rootElement: root,
            targetUrl: targetUrl || (typeof window !== 'undefined' ? window.location.href : ''),
            navigationId: currentNavId,
          },
        })
      );
    }
    return currentNavId;
  }

  function triggerPageReady(targetUrl, rootElement, transitionType, navId) {
    if (typeof document !== 'undefined') {
      const root = rootElement || document.getElementById('main-content') || document.body;
      document.dispatchEvent(
        new CustomEvent('app:pageReady', {
          bubbles: true,
          detail: {
            rootElement: root,
            targetUrl: targetUrl || (typeof window !== 'undefined' ? window.location.href : ''),
            transitionType: transitionType || 'htmx',
            navigationId: navId !== undefined ? navId : activeNavigationId,
          },
        })
      );
    }
  }

  async function handlePageTransition(targetElement, targetUrl, transitionType = 'htmx', forcedNavId) {
    const navId = forcedNavId !== undefined ? forcedNavId : activeNavigationId;
    const url = targetUrl || (typeof window !== 'undefined' ? window.location.href : '');
    const manifest = parseManifest(targetElement || document);

    if (!manifest) {
      if (!isSuperseded(navId)) {
        triggerPageReady(url, targetElement, transitionType, navId);
      }
      return;
    }

    try {
      await syncStylesheets(manifest.styles, url, navId);
      if (isSuperseded(navId)) return;

      await syncScripts(manifest.scripts, url, navId);
      if (isSuperseded(navId)) return;

      triggerPageReady(url, targetElement, transitionType, navId);
    } catch (err) {
      if (isSuperseded(navId)) return;
      triggerPageReady(url, targetElement, transitionType, navId);
      handleAssetLoadError(url, err);
    }
  }

  function getRequestVerb(detail) {
    if (!detail) return 'GET';
    const verb = detail.verb || detail.requestConfig?.verb;
    if (verb) return String(verb).toUpperCase();
    if (detail.elt && detail.elt.getAttribute) {
      if (detail.elt.getAttribute('hx-post')) return 'POST';
      if (detail.elt.getAttribute('hx-put')) return 'PUT';
      if (detail.elt.getAttribute('hx-patch')) return 'PATCH';
      if (detail.elt.getAttribute('hx-delete')) return 'DELETE';
      const method = detail.elt.getAttribute('method');
      if (method) return String(method).toUpperCase();
    }
    return 'GET';
  }

  function isPageNavigation(detail) {
    if (!detail) return false;
    if (detail.boosted === true || detail.requestConfig?.boosted === true) return true;
    const target = detail.target;
    if (!target) return false;
    const isMainTarget = (
      target === document.body ||
      target.id === 'main-content' ||
      target.tagName?.toLowerCase() === 'body' ||
      (target.classList && target.classList.contains('site-main'))
    );
    if (isMainTarget && !detail.elt?.hasAttribute('hx-target')) {
      return true;
    }
    return isMainTarget;
  }

  function isPageGetNavigation(detail) {
    if (!isPageNavigation(detail)) return false;
    return getRequestVerb(detail) === 'GET';
  }

  function extractRequestUrl(detail) {
    if (!detail) return '';
    if (detail.pathInfo?.requestPath) return detail.pathInfo.requestPath;
    if (detail.requestConfig?.path) return detail.requestConfig.path;
    if (detail.xhr?.responseURL) return detail.xhr.responseURL;
    if (detail.elt && detail.elt.getAttribute) {
      const href = detail.elt.getAttribute('href') || detail.elt.getAttribute('hx-get') || detail.elt.getAttribute('action');
      if (href) return href;
    }
    return typeof window !== 'undefined' ? window.location.href : '';
  }

  function registerInitialAssets() {
    if (typeof document === 'undefined') return;

    const scripts = document.querySelectorAll('script[src]');
    scripts.forEach((s) => {
      const src = s.getAttribute('src');
      if (src) loadedScriptUrls.add(src);
      if (s.id && s.id.startsWith('script-')) {
        loadedScriptHandles.add(s.id.substring(7));
      }
    });

    const manifest = parseManifest(document);
    if (manifest && Array.isArray(manifest.scripts)) {
      manifest.scripts.forEach((s) => {
        if (s.url) loadedScriptUrls.add(s.url);
        if (s.handle) loadedScriptHandles.add(s.handle);
      });
    }
  }

  function init() {
    if (isInitialized || typeof document === 'undefined') return;
    isInitialized = true;

    registerInitialAssets();

    document.addEventListener('htmx:beforeRequest', (event) => {
      const isPageNav = isPageNavigation(event.detail);
      const isGetNav = isPageGetNavigation(event.detail);

      if (!isPageNav) return;

      if (isGetNav) {
        if (activePageXhr && typeof activePageXhr.abort === 'function') {
          if (event.detail?.xhr !== activePageXhr) {
            try {
              activePageXhr.abort();
            } catch (e) {}
          }
        }
        activePageXhr = event.detail?.xhr || null;
      }

      const url = extractRequestUrl(event.detail);
      const targetEl = event.detail?.target || document.getElementById('main-content') || document.body;
      const navId = triggerBeforePageChange(url, targetEl);
      if (event.detail) {
        event.detail.__assetNavId = navId;
        if (event.detail.requestConfig) {
          event.detail.requestConfig.__assetNavId = navId;
        }
        if (event.detail.xhr && typeof event.detail.xhr === 'object') {
          navigationIdsByRequest.set(event.detail.xhr, navId);
        }
      }
    });

    document.addEventListener('htmx:beforeSwap', (event) => {
      if (!isPageNavigation(event.detail)) return;
      const requestNavId = event.detail?.__assetNavId
        ?? event.detail?.requestConfig?.__assetNavId
        ?? (event.detail?.xhr && typeof event.detail.xhr === 'object' ? navigationIdsByRequest.get(event.detail.xhr) : undefined);

      if (requestNavId !== undefined && requestNavId < activeNavigationId) {
        if (event.detail) {
          event.detail.shouldSwap = false;
        }
        return;
      }
    });

    document.addEventListener('htmx:afterSwap', (event) => {
      if (!isPageNavigation(event.detail)) return;
      const targetEl = event.detail?.target || document.getElementById('main-content') || document.body;
      const url = extractRequestUrl(event.detail) || (typeof window !== 'undefined' ? window.location.href : '');
      const requestNavId = event.detail?.xhr && typeof event.detail.xhr === 'object'
        ? navigationIdsByRequest.get(event.detail.xhr)
        : undefined;
      const navId = event.detail?.__assetNavId ?? event.detail?.requestConfig?.__assetNavId ?? requestNavId;

      if (navId !== undefined && navId < activeNavigationId) {
        return;
      }

      if (activePageXhr && event.detail?.xhr === activePageXhr) {
        activePageXhr = null;
      }

      handlePageTransition(targetEl, url, 'htmx', navId);
    });

    const handleRequestEnd = (event) => {
      if (activePageXhr && event.detail?.xhr === activePageXhr) {
        activePageXhr = null;
      }
    };
    document.addEventListener('htmx:afterRequest', handleRequestEnd);
    document.addEventListener('htmx:abort', handleRequestEnd);
    document.addEventListener('htmx:sendAbort', handleRequestEnd);

    document.addEventListener('htmx:historyRestore', () => {
      activeNavigationId += 1;
      const url = typeof window !== 'undefined' ? window.location.href : '';
      handlePageTransition(document.body, url, 'history', activeNavigationId);
    });

    triggerPageReady(typeof window !== 'undefined' ? window.location.href : '', document, 'initial', activeNavigationId);
  }

  if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', () => init());
    } else {
      init();
    }
  }

  return {
    parseManifest,
    syncStylesheets,
    syncScripts,
    handleAssetLoadError,
    triggerBeforePageChange,
    triggerPageReady,
    handlePageTransition,
    getLoadedScripts: () => ({ urls: Array.from(loadedScriptUrls), handles: Array.from(loadedScriptHandles) }),
    clearLoadedState: () => {
      loadedScriptUrls.clear();
      loadedScriptHandles.clear();
      activeNavigationId = 0;
      activePageXhr = null;
      isInitialized = false;
    },
    init,
  };
});
