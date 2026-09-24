import { initImageLoader } from '../common/image-loader.js';

export var profileTabCache = new Map();
var activeTabAbortController = null;

export function getProfileUserId(container) {
  var el = container && typeof container.querySelector === 'function' ? container.querySelector('[data-profile-user-id]') : null;
  return el ? el.dataset.profileUserId : (typeof window !== 'undefined' ? window.location.pathname : 'default');
}

export function switchProfileTab(tabName, pushState = true, root = document) {
  if (!tabName) return;
  var container = root || document;
  var targetPane = container.querySelector('#tab-' + tabName);
  var targetBtn = container.querySelector('.tab-link[data-tab="' + tabName + '"]');
  if (!targetPane || !targetBtn) return;

  var tabsContainer = targetBtn.closest('.tabs');
  if (tabsContainer) {
    tabsContainer.querySelectorAll('.tab-link').forEach(function(tl) {
      tl.classList.remove('tab-link--active');
      tl.setAttribute('aria-selected', 'false');
    });
    tabsContainer.querySelectorAll('.tab-pane').forEach(function(tp) {
      tp.classList.remove('active');
    });
  }

  targetBtn.classList.add('tab-link--active');
  targetBtn.setAttribute('aria-selected', 'true');
  targetPane.classList.add('active');

  if (pushState && typeof window !== 'undefined' && window.history && typeof window.history.pushState === 'function') {
    var url = new URL(window.location.href);
    url.searchParams.set('tab', tabName);
    window.history.pushState({ tab: tabName }, '', url.toString());
  }

  if (targetPane.dataset.loaded === '1') {
    return;
  }

  var profileId = getProfileUserId(container);
  var scopedKey = profileId + ':' + tabName;

  if (profileTabCache.has(scopedKey) || profileTabCache.has(tabName)) {
    var cached = profileTabCache.get(scopedKey) || profileTabCache.get(tabName);
    targetPane.innerHTML = cached;
    targetPane.dataset.loaded = '1';
    initImageLoader(targetPane);
    return;
  }

  if (activeTabAbortController) {
    activeTabAbortController.abort();
    activeTabAbortController = null;
  }

  activeTabAbortController = new AbortController();
  var fetchUrl = new URL(window.location.href);
  fetchUrl.searchParams.set('tab', tabName);
  fetchUrl.searchParams.set('tab_partial', '1');

  var fetchFn = (typeof window !== 'undefined' && typeof window.fetch === 'function') ? window.fetch : fetch;
  fetchFn(fetchUrl.toString(), {
    method: 'GET',
    headers: {
      'Accept': 'text/html'
    },
    signal: activeTabAbortController.signal
  })
    .then(function(res) {
      if (!res.ok) throw new Error('Failed to load tab');
      return res.text();
    })
    .then(function(html) {
      profileTabCache.set(scopedKey, html);
      profileTabCache.set(tabName, html);
      targetPane.innerHTML = html;
      targetPane.dataset.loaded = '1';
      initImageLoader(targetPane);
    })
    .catch(function(err) {
      if (err.name === 'AbortError') return;
      targetPane.innerHTML = '<div class="card p-6 text-center text-muted"><p class="mb-3">' + (targetPane.dataset.errorText || 'Failed to load') + '</p><button type="button" class="btn btn--sm btn--primary btn-retry-tab" data-tab="' + tabName + '"><i class="fa-solid fa-rotate-right mr-1.5"></i>Retry</button></div>';
      var retryBtn = targetPane.querySelector('.btn-retry-tab');
      if (retryBtn) {
        retryBtn.addEventListener('click', function(e) {
          e.preventDefault();
          targetPane.dataset.loaded = '0';
          switchProfileTab(tabName, false, container);
        });
      }
    });
}

export function initProfilePage(root = document) {
  if (typeof document === 'undefined') return;
  var container = root || document;

  initImageLoader(container);

  var activePane = container.querySelector('.tab-pane.active[data-loaded="1"]');
  if (activePane && activePane.dataset.tab) {
    var profileId = getProfileUserId(container);
    profileTabCache.set(profileId + ':' + activePane.dataset.tab, activePane.innerHTML);
    profileTabCache.set(activePane.dataset.tab, activePane.innerHTML);
  }

  var tabLinks = container.querySelectorAll('.tab-link[data-tab]');
  tabLinks.forEach(function(link) {
    if (link.dataset.profileTabBound === '1') return;
    link.dataset.profileTabBound = '1';

    link.addEventListener('click', function(e) {
      e.preventDefault();
      e.stopPropagation();
      var tab = link.dataset.tab;
      switchProfileTab(tab, true, container);
    });
  });

  if (typeof window !== 'undefined' && !window.__profilePopstateBound) {
    window.__profilePopstateBound = true;
    window.addEventListener('popstate', function() {
      var params = new URLSearchParams(window.location.search);
      var currentTab = params.get('tab') || 'threads';
      switchProfileTab(currentTab, false, document);
    });
  }
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
      initProfilePage();
    });
  } else {
    initProfilePage();
  }

  document.addEventListener('htmx:afterSwap', function(e) {
    initProfilePage(e.target instanceof Element ? e.target : document);
  });
}
