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
  const loadedScriptUrlByHandle = new Map();
  const navigationIdsByRequest = new WeakMap();
  const manifestsByUrl = new Map();
  let activeNavigationId = 0;
  let activePageXhr = null;
  let eventsBound = false;
  const ASSET_LOAD_TIMEOUT_MS = 10000;
  const VISUAL_READY_TIMEOUT_MS = 60;
  const DOM_QUIET_MS = 8;
  const DOM_QUIET_MAX_MS = 120;
  const REVEAL_WATCHDOG_MS = ASSET_LOAD_TIMEOUT_MS + 2000;
  let revealWatchdogTimer = null;

  function parseManifest(root, rawHtml) {
    if (typeof rawHtml === 'string' && rawHtml.includes('navigation-assets')) {
      try {
        const match = rawHtml.match(/<script[^>]*id=["']navigation-assets["'][^>]*>([\s\S]*?)<\/script>/i);
        if (match && match[1]) {
          return JSON.parse(match[1]);
        }
      } catch (_) {}
    }
    if (typeof root === 'string') {
      try {
        const match = root.match(/<script[^>]*id=["']navigation-assets["'][^>]*>([\s\S]*?)<\/script>/i);
        if (match && match[1]) {
          return JSON.parse(match[1]);
        }
      } catch (_) {}
    }
    const container = root && typeof root === 'object' ? root : (typeof document !== 'undefined' ? document : null);
    if (!container) return null;
    if (typeof document !== 'undefined' && container !== document) {
      const holder =
        (container.dataset && container.dataset.navigationManifest ? container : null) ||
        (container.querySelector ? container.querySelector('[data-navigation-manifest]') : null);
      if (holder && holder.dataset && holder.dataset.navigationManifest) {
        try {
          return JSON.parse(holder.dataset.navigationManifest);
        } catch (_) {}
      }
    }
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

  function persistManifestOnDom(manifest) {
    if (!manifest || typeof document === 'undefined') return;
    try {
      const serialized = JSON.stringify(manifest);
      const existingScript = document.getElementById('navigation-assets');
      if (existingScript) {
        existingScript.textContent = serialized;
      }
      const mainEl = document.getElementById('main-content');
      if (mainEl) {
        mainEl.setAttribute('data-navigation-manifest', serialized);
      }
    } catch (_) {}
  }

  function getActiveHead() {
    return (typeof document !== 'undefined' && (document.head || document.getElementsByTagName('head')[0])) || null;
  }

  function isSuperseded(navId) {
    return navId !== undefined && navId !== 0 && navId < activeNavigationId;
  }

  function normalizeUrl(url) {
    try {
      const clean = String(url).replace(/&amp;/g, '&');
      return new URL(clean, document.baseURI).href;
    } catch {
      return url;
    }
  }

  function normalizePageUrl(url) {
    try {
      const normalized = new URL(String(url || ''), document.baseURI);
      normalized.hash = '';
      return normalized.href;
    } catch {
      return String(url || '');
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
    link.dataset.navigationManaged = 'true';
    applyAttributes(link, styleInfo.attributes);
    link.href = styleInfo.url;
    return link;
  }

  function syncStylesheets(manifestStyles, targetUrl, navId) {
    if (!Array.isArray(manifestStyles)) {
      return Promise.resolve();
    }
    if (isSuperseded(navId)) {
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
          if (isSuperseded(navId)) {
            nextLink.remove();
            resolve();
            return;
          }
          nextLink.remove();
          reject(new Error(`Failed to load stylesheet: ${styleInfo.url}`));
        }, ASSET_LOAD_TIMEOUT_MS);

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

      Array.from(head.querySelectorAll('link[data-navigation-managed="true"][rel="stylesheet"][id]')).forEach((link) => {
        if (!link.id.includes('--pending-') && !targetStyleMap.has(link.id)) {
          link.remove();
        }
      });

      const orderedLinks = manifestStyles
        .map((styleInfo) => (styleInfo && styleInfo.id ? head.querySelector(`link[id="${styleInfo.id}"]`) : null))
        .filter(Boolean);
      const currentLinks = Array.from(head.querySelectorAll('link[rel="stylesheet"][id]'))
        .filter((link) => targetStyleMap.has(link.id));
      if (orderedLinks.some((link, idx) => link !== currentLinks[idx])) {
        orderedLinks.forEach((link) => {
          head.appendChild(link);
        });
      }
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
      const scriptById = id ? document.getElementById(id) : null;

      const alreadyLoaded =
        loadedScriptUrls.has(normalizeUrl(url)) ||
        (handle && loadedScriptUrlByHandle.get(handle) === normalizeUrl(url)) ||
        Boolean(scriptById?.src && normalizeUrl(scriptById.src) === normalizeUrl(url)) ||
        Array.from(document.querySelectorAll('script[src]')).some((script) => normalizeUrl(script.src) === normalizeUrl(url));

      if (alreadyLoaded) {
        loadedScriptUrls.add(normalizeUrl(url));
        if (handle) {
          loadedScriptHandles.add(handle);
          loadedScriptUrlByHandle.set(handle, normalizeUrl(url));
        }
        continue;
      }

      await new Promise((resolve, reject) => {
        const script = document.createElement('script');
        if (id) script.id = scriptById ? `${id}--pending-${navId || activeNavigationId}` : id;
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
          if (isSuperseded(navId)) {
            script.remove();
            resolve();
            return;
          }
          script.remove();
          reject(new Error(`Failed to load script: ${url}`));
        }, ASSET_LOAD_TIMEOUT_MS);

        script.onload = () => {
          clearTimeout(timeout);
          if (scriptById && scriptById !== script) {
            scriptById.remove();
            script.id = id;
          }
          loadedScriptUrls.add(normalizeUrl(url));
          if (handle) {
            loadedScriptHandles.add(handle);
            loadedScriptUrlByHandle.set(handle, normalizeUrl(url));
          }
          resolve();
        };

        script.onerror = () => {
          clearTimeout(timeout);
          script.remove();
          reject(new Error(`Failed to load script: ${url}`));
        };

        script.src = url;
        head.appendChild(script);
      });
    }
  }

  function nextPaint() {
    return new Promise((resolve) => {
      if (typeof window === 'undefined' || typeof window.requestAnimationFrame !== 'function') {
        setTimeout(resolve, 0);
        return;
      }
      let resolved = false;
      const finish = () => {
        if (resolved) return;
        resolved = true;
        resolve();
      };
      window.requestAnimationFrame(() => window.requestAnimationFrame(finish));
      setTimeout(finish, 16);
    });
  }

  function waitForElementResource(element) {
    if (element.tagName === 'IMG') {
      if (element.loading === 'lazy' || !element.getAttribute('src')) return Promise.resolve();
      if (element.complete) {
        return typeof element.decode === 'function' ? element.decode().catch(() => undefined) : Promise.resolve();
      }
      return new Promise((resolve) => {
        element.addEventListener('load', resolve, { once: true });
        element.addEventListener('error', resolve, { once: true });
      });
    }
    if (element.tagName === 'VIDEO') {
      if (element.readyState >= 2 || !element.currentSrc) return Promise.resolve();
      return new Promise((resolve) => {
        element.addEventListener('loadeddata', resolve, { once: true });
        element.addEventListener('error', resolve, { once: true });
      });
    }
    if (element.tagName === 'IFRAME') {
      if (element.dataset.ready === 'true') return Promise.resolve();
      return new Promise((resolve) => {
        element.addEventListener('load', resolve, { once: true });
        element.addEventListener('error', resolve, { once: true });
      });
    }
    return Promise.resolve();
  }

  function isCriticalVisualResource(element) {
    if (element.dataset.navigationCritical === 'true') return true;
    if (element.hidden || element.closest('[hidden], [aria-hidden="true"]')) return false;
    if (typeof window !== 'undefined' && typeof window.getComputedStyle === 'function') {
      const style = window.getComputedStyle(element);
      if (style.display === 'none' || style.visibility === 'hidden') return false;
    }
    if (typeof element.getBoundingClientRect !== 'function' || typeof window === 'undefined') return true;
    const rect = element.getBoundingClientRect();
    if (rect.width === 0 && rect.height === 0) return false;
    return rect.bottom >= 0 && rect.top <= window.innerHeight * 1.25 && rect.right >= 0 && rect.left <= window.innerWidth;
  }

  function waitForDomQuiet(root) {
    if (typeof MutationObserver === 'undefined' || !root) return Promise.resolve();
    return new Promise((resolve) => {
      let quietTimer = null;
      let maxTimer = null;
      const observer = new MutationObserver(() => {
        clearTimeout(quietTimer);
        quietTimer = setTimeout(finish, DOM_QUIET_MS);
      });
      const finish = () => {
        clearTimeout(quietTimer);
        clearTimeout(maxTimer);
        observer.disconnect();
        resolve();
      };
      observer.observe(root, { childList: true, subtree: true, attributes: true });
      quietTimer = setTimeout(finish, DOM_QUIET_MS);
      maxTimer = setTimeout(finish, DOM_QUIET_MAX_MS);
    });
  }

  async function waitForVisualReadiness(rootElement, navId) {
    if (isSuperseded(navId) || typeof document === 'undefined') return;
    const root = rootElement?.querySelectorAll ? rootElement : (document.getElementById('main-content') || document.body);
    const resources = root
      ? Array.from(root.querySelectorAll('img, video, iframe')).filter(isCriticalVisualResource).map(waitForElementResource)
      : [];

    await Promise.race([
      Promise.allSettled(resources),
      new Promise((resolve) => setTimeout(resolve, VISUAL_READY_TIMEOUT_MS)),
    ]);
    if (isSuperseded(navId)) return;
    await waitForDomQuiet(root);
    await nextPaint();
  }

  async function preparePageForCommit(rootElement, navId) {
    if (isSuperseded(navId)) return;
    if (typeof window !== 'undefined' && typeof window.preparePageForCommit === 'function') {
      try {
        await window.preparePageForCommit(rootElement || document, navId);
      } catch (error) {
        console.error(error);
      }
    }
  }

  function armRevealWatchdog(targetUrl, rootElement, transitionType, navId) {
    clearTimeout(revealWatchdogTimer);
    revealWatchdogTimer = setTimeout(() => {
      revealWatchdogTimer = null;
      if (isSuperseded(navId)) return;
      const mainEl = typeof document !== 'undefined' ? document.getElementById('main-content') : null;
      if (mainEl && mainEl.classList.contains('page-content-pending')) {
        triggerPageReady(targetUrl, rootElement, transitionType, navId);
      }
    }, REVEAL_WATCHDOG_MS);
  }

  function handleAssetLoadError(targetUrl, error) {
    if (typeof document !== 'undefined') {
      const bar = document.getElementById('spa-progress-bar');
      if (bar) {
        bar.classList.remove('is-active', 'is-loading', 'is-swapping', 'is-finished');
        bar.classList.add('is-error');
      }
      const centerLoader = document.getElementById('spa-center-loader');
      if (centerLoader) {
        centerLoader.classList.add('is-visible');
        centerLoader.setAttribute('aria-hidden', 'false');
      }
      document.dispatchEvent(
        new CustomEvent('app:assetLoadError', {
          bubbles: true,
          detail: {
            targetUrl: targetUrl || (typeof window !== 'undefined' ? window.location.href : ''),
            error: error || null,
          },
        })
      );
    }
    if (targetUrl && typeof window !== 'undefined' && window.location) {
      window.location.href = targetUrl;
    }
  }

  function triggerBeforePageChange(targetUrl, rootElement, forcedNavId) {
    if (forcedNavId !== undefined && forcedNavId !== null && forcedNavId !== 0) {
      activeNavigationId = Math.max(activeNavigationId, forcedNavId);
    } else {
      activeNavigationId += 1;
    }
    const currentNavId = forcedNavId !== undefined && forcedNavId !== null && forcedNavId !== 0 ? forcedNavId : activeNavigationId;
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
    clearTimeout(revealWatchdogTimer);
    revealWatchdogTimer = null;
    const currentNavId = navId !== undefined && navId !== null ? navId : activeNavigationId;
    if (typeof document !== 'undefined') {
      const root = rootElement || document.getElementById('main-content') || document.body;
      document.dispatchEvent(
        new CustomEvent('app:pageReady', {
          bubbles: true,
          detail: {
            rootElement: root,
            targetUrl: targetUrl || (typeof window !== 'undefined' ? window.location.href : ''),
            transitionType: transitionType || 'htmx',
            navigationId: currentNavId,
          },
        })
      );
      if (!isSuperseded(currentNavId)) {
        const mainEl = document.getElementById('main-content');
        if (mainEl) {
          mainEl.removeAttribute('aria-busy');
          mainEl.removeAttribute('inert');
          mainEl.classList.remove('page-content-pending');
        }
        if (document.body) {
          document.body.classList.remove('is-page-transitioning', 'is-page-assets-pending');
        }
        const centerLoader = document.getElementById('spa-center-loader');
        if (centerLoader) {
          centerLoader.classList.remove('is-visible');
          centerLoader.setAttribute('aria-hidden', 'true');
        }
      }
    }
    return currentNavId;
  }

  async function handlePageTransition(targetElement, targetUrl, transitionType = 'htmx', forcedNavId, rawHtml) {
    const navId = forcedNavId !== undefined && forcedNavId !== null ? forcedNavId : activeNavigationId;
    const url = targetUrl || (typeof window !== 'undefined' ? window.location.href : '');
    const pageUrl = normalizePageUrl(url);
    const parsedManifest = parseManifest(targetElement || document, rawHtml);
    const manifest = transitionType === 'history'
      ? (manifestsByUrl.get(pageUrl) || parsedManifest)
      : parsedManifest;

    if (manifest) {
      manifestsByUrl.set(pageUrl, manifest);
      persistManifestOnDom(manifest);
    }

    try {
      if (isSuperseded(navId)) {
        return;
      }

      if (manifest) {
        await syncStylesheets(manifest.styles, url, navId);
        if (isSuperseded(navId)) {
          return;
        }

        await syncScripts(manifest.scripts, url, navId);
        if (isSuperseded(navId)) {
          return;
        }
      }

      await preparePageForCommit(targetElement, navId);
      if (isSuperseded(navId)) return;

      await waitForVisualReadiness(targetElement, navId);
    } catch (err) {
      if (isSuperseded(navId)) return;
      handleAssetLoadError(url, err);
      return;
    }

    if (!isSuperseded(navId)) {
      triggerPageReady(url, targetElement, transitionType, navId);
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
      if (src) loadedScriptUrls.add(normalizeUrl(src));
      if (s.id && s.id.startsWith('script-')) {
        const handle = s.id.substring(7);
        loadedScriptHandles.add(handle);
        if (src) loadedScriptUrlByHandle.set(handle, normalizeUrl(src));
      }
    });

    const manifest = parseManifest(document);
    if (manifest && Array.isArray(manifest.scripts)) {
      manifest.scripts.forEach((s) => {
        if (s.url) loadedScriptUrls.add(normalizeUrl(s.url));
        if (s.handle) {
          loadedScriptHandles.add(s.handle);
          if (s.url) loadedScriptUrlByHandle.set(s.handle, normalizeUrl(s.url));
        }
      });
    }

    if (manifest) {
      manifestsByUrl.set(normalizePageUrl(typeof window !== 'undefined' ? window.location.href : ''), manifest);
      persistManifestOnDom(manifest);
    }

    if (manifest && Array.isArray(manifest.styles)) {
      manifest.styles.forEach((styleInfo) => {
        if (!styleInfo?.id) return;
        const link = document.getElementById(styleInfo.id);
        if (link?.tagName === 'LINK') {
          link.dataset.navigationManaged = 'true';
        }
      });
    }
  }

  function init() {
    if (typeof document === 'undefined') return;

    registerInitialAssets();

    if (!eventsBound) {
      eventsBound = true;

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
      const existingNavId = event.detail?.__navigationId ?? event.detail?.__progressNavId;
      const navId = triggerBeforePageChange(url, targetEl, existingNavId);
      if (event.detail) {
        event.detail.__navigationId = navId;
        event.detail.__assetNavId = navId;
        if (event.detail.requestConfig) {
          event.detail.requestConfig.__navigationId = navId;
          event.detail.requestConfig.__assetNavId = navId;
        }
        if (event.detail.xhr && typeof event.detail.xhr === 'object') {
          navigationIdsByRequest.set(event.detail.xhr, navId);
        }
      }
    });

    document.addEventListener('htmx:beforeSwap', (event) => {
      if (!isPageNavigation(event.detail)) return;
      const requestNavId = event.detail?.__navigationId
        ?? event.detail?.__assetNavId
        ?? event.detail?.requestConfig?.__navigationId
        ?? event.detail?.requestConfig?.__assetNavId
        ?? (event.detail?.xhr && typeof event.detail.xhr === 'object' ? navigationIdsByRequest.get(event.detail.xhr) : undefined);

      if (requestNavId !== undefined && requestNavId < activeNavigationId) {
        if (event.detail) {
          event.detail.shouldSwap = false;
        }
        return;
      }

      const xhr = event.detail?.xhr;
      const resp = xhr ? xhr.responseText : '';
      const target = event.detail?.target;
      const isTargetingMain = target && (target.id === 'main-content' || (target.classList && target.classList.contains('site-main')));
      if (isTargetingMain && resp && !resp.includes('id="main-content"') && !resp.includes("id='main-content'") && !resp.includes('<main')) {
        if (event.detail) {
          event.detail.shouldSwap = false;
        }
        const targetUrl = extractRequestUrl(event.detail) || xhr?.responseURL || (typeof window !== 'undefined' ? window.location.href : '');
        if (targetUrl && typeof window !== 'undefined' && window.location) {
          window.location.href = targetUrl;
        }
        return;
      }

      const manifest = parseManifest(document, resp);
      const targetUrl = extractRequestUrl(event.detail) || xhr?.responseURL || (typeof window !== 'undefined' ? window.location.href : '');
      if (manifest) {
        manifestsByUrl.set(normalizePageUrl(targetUrl), manifest);
      }

      const prefersReducedMotion = typeof window !== 'undefined' && window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (!prefersReducedMotion && event.detail && event.detail.shouldSwap !== false) {
        const existingSwap = String(event.detail.swapOverride || event.detail.elt?.getAttribute('hx-swap') || 'innerHTML');
        if (!existingSwap.includes('swap:')) {
          event.detail.swapOverride = existingSwap + ' swap:140ms';
        }
        const mainEl = document.getElementById('main-content');
        if (mainEl) {
          mainEl.classList.add('page-content-leaving');
        }
      }
    });

    document.addEventListener('htmx:afterSwap', (event) => {
      if (!isPageNavigation(event.detail)) return;
      const targetEl = event.detail?.target || document.getElementById('main-content') || document.body;
      const url = extractRequestUrl(event.detail) || (typeof window !== 'undefined' ? window.location.href : '');
      const requestNavId = event.detail?.xhr && typeof event.detail.xhr === 'object'
        ? navigationIdsByRequest.get(event.detail.xhr)
        : undefined;
      const navId = event.detail?.__navigationId
        ?? event.detail?.__assetNavId
        ?? event.detail?.requestConfig?.__navigationId
        ?? event.detail?.requestConfig?.__assetNavId
        ?? requestNavId;

      if (navId !== undefined && navId < activeNavigationId) {
        return;
      }

      if (activePageXhr && event.detail?.xhr === activePageXhr) {
        activePageXhr = null;
      }

      const mainEl = typeof document !== 'undefined' ? document.getElementById('main-content') : null;
      if (mainEl) {
        mainEl.classList.remove('page-content-leaving');
        if (!mainEl.classList.contains('page-content-pending')) {
          mainEl.classList.add('page-content-pending');
        }
      }
      if (document.body && !document.body.classList.contains('is-page-assets-pending')) {
        document.body.classList.add('is-page-assets-pending');
      }

      const rawHtml = event.detail?.xhr?.responseText || '';
      armRevealWatchdog(url, targetEl, 'htmx', navId);
      handlePageTransition(targetEl, url, 'htmx', navId, rawHtml);
    });

    const handleRequestEnd = (event) => {
      if (activePageXhr && event.detail?.xhr === activePageXhr) {
        activePageXhr = null;
      }
    };
    document.addEventListener('htmx:afterRequest', handleRequestEnd);
    document.addEventListener('htmx:abort', handleRequestEnd);
    document.addEventListener('htmx:sendAbort', handleRequestEnd);
    document.addEventListener('htmx:responseError', handleRequestEnd);
    document.addEventListener('htmx:sendError', handleRequestEnd);
    document.addEventListener('htmx:timeout', handleRequestEnd);

    const isManagedHeadElement = (el) => {
      const target = el?.tagName ? el : el?.firstElementChild;
      if (!target || !target.tagName) return false;
      const tag = target.tagName.toUpperCase();
      const id = target.id || '';
      if (target.dataset?.navigationManaged === 'true') return true;
      if (tag === 'LINK' && id.startsWith('style-')) return true;
      if (tag === 'SCRIPT' && (id === 'navigation-assets' || id.startsWith('script-') || target.hasAttribute('src'))) return true;
      return false;
    };

    document.addEventListener('htmx:addingHeadElement', (event) => {
      if (isManagedHeadElement(event.detail?.headElement)) {
        event.preventDefault();
      }
    });

    document.addEventListener('htmx:removingHeadElement', (event) => {
      if (isManagedHeadElement(event.detail?.headElement)) {
        event.preventDefault();
      }
    });

    document.addEventListener('htmx:beforeHistorySave', (event) => {
      const mainEl = typeof document !== 'undefined' ? document.getElementById('main-content') : null;
      if (mainEl) {
        mainEl.classList.remove('page-content-swapping', 'page-content-pending', 'page-content-leaving');
        mainEl.removeAttribute('aria-busy');
        mainEl.removeAttribute('inert');
      }
      if (document.body) {
        document.body.classList.remove('is-page-transitioning', 'is-page-assets-pending');
        document.body.removeAttribute('aria-busy');
      }
      const centerLoader = typeof document !== 'undefined' ? document.getElementById('spa-center-loader') : null;
      if (centerLoader) {
        centerLoader.classList.remove('is-visible');
        centerLoader.setAttribute('aria-hidden', 'true');
      }
      const savePath = event?.detail?.path || (typeof window !== 'undefined' ? window.location.href : '');
      const saveUrl = normalizePageUrl(savePath);
      const currentManifest = (mainEl ? parseManifest(mainEl) : null) || manifestsByUrl.get(saveUrl) || parseManifest(document);
      if (currentManifest) {
        if (saveUrl) {
          manifestsByUrl.set(saveUrl, currentManifest);
        }
        persistManifestOnDom(currentManifest);
      }
    });

    document.addEventListener('htmx:historyRestore', (event) => {
      const url = event?.detail?.path || (typeof window !== 'undefined' ? window.location.href : '');
      const navId = triggerBeforePageChange(url, document.body);
      const mainEl = document.getElementById('main-content');
      if (mainEl) mainEl.classList.add('page-content-pending');
      if (document.body) document.body.classList.add('is-page-assets-pending');
      armRevealWatchdog(url, document.body, 'history', navId);
      handlePageTransition(document.body, url, 'history', navId, event?.detail?.serverResponse || '');
    });
    }

    const initialNavigationId = activeNavigationId;
    waitForVisualReadiness(document, initialNavigationId).then(() => {
      if (activeNavigationId !== initialNavigationId) return;
      triggerPageReady(typeof window !== 'undefined' ? window.location.href : '', document, 'initial', initialNavigationId);
    });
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
    waitForVisualReadiness,
    handleAssetLoadError,
    triggerBeforePageChange,
    triggerPageReady,
    handlePageTransition,
    getActiveNavigationId: () => activeNavigationId,
    getLoadedScripts: () => ({ urls: Array.from(loadedScriptUrls), handles: Array.from(loadedScriptHandles) }),
    clearLoadedState: () => {
      clearTimeout(revealWatchdogTimer);
      revealWatchdogTimer = null;
      loadedScriptUrls.clear();
      loadedScriptHandles.clear();
      loadedScriptUrlByHandle.clear();
      manifestsByUrl.clear();
      activeNavigationId = 0;
      activePageXhr = null;
    },
    init,
  };
});
