import { initAvatarFallbacks } from '../common/avatar-fallback.js';
import { initImageLoader } from '../common/image-loader.js';
import { initProfileTabsScroller, scrollProfileTabIntoView } from '../components/profile-tabs-scroller.js';

export var profileTabCache = new Map();
var activeTabAbortController = null;

function refreshTabPane(targetPane, tabName) {
  if (!targetPane) return;
  if (typeof window !== 'undefined' && window.DataSaver && typeof window.DataSaver.refreshMedia === 'function') {
    try { window.DataSaver.refreshMedia(targetPane); } catch (_) {}
  }
  initAvatarFallbacks(targetPane);
  initImageLoader(targetPane);
  initProfileVisitorsView(targetPane);
  if (typeof window !== 'undefined' && window.htmx && typeof window.htmx.process === 'function') {
    try { window.htmx.process(targetPane); } catch (_) {}
  }
  if (typeof document !== 'undefined') {
    document.dispatchEvent(new CustomEvent('profile:tabLoaded', { detail: { tab: tabName, container: targetPane } }));
  }
  if (typeof window !== 'undefined' && typeof window.requestAnimationFrame === 'function') {
    window.requestAnimationFrame(function() {
      if (window.DataSaver && typeof window.DataSaver.refreshMedia === 'function') {
        try { window.DataSaver.refreshMedia(targetPane); } catch (_) {}
      }
      initAvatarFallbacks(targetPane);
    });
  }
}

export function getProfileUserId(container) {
  var el = container && typeof container.querySelector === 'function' ? container.querySelector('[data-profile-user-id]') : null;
  return el ? el.dataset.profileUserId : (typeof window !== 'undefined' ? window.location.pathname : 'default');
}

export function initProfileVisitorsView(root = document) {
  if (typeof document === 'undefined') return;
  var container = root || document;
  var switchers = container.querySelectorAll('.profile-visitors-view-switcher, [data-visitors-switcher]');
  switchers.forEach(function(switcher) {
    if (switcher.__visitorsBound) return;
    switcher.__visitorsBound = true;

    var targetId = switcher.dataset.target || 'profile-visitors-container';
    var gridContainer = container.querySelector('#' + targetId) || container.querySelector('.profile-visitors-container');
    if (!gridContainer) return;

    var savedMode = 'grid';
    try {
      if (typeof localStorage !== 'undefined') {
        savedMode = localStorage.getItem('manux_profile_visitors_view') || 'grid';
      }
    } catch (_) {}

    applyVisitorsView(gridContainer, switcher, savedMode);

    switcher.querySelectorAll('[data-visitors-view]').forEach(function(btn) {
      btn.addEventListener('click', function(e) {
        e.preventDefault();
        var mode = btn.dataset.visitorsView || 'grid';
        try {
          if (typeof localStorage !== 'undefined') {
            localStorage.setItem('manux_profile_visitors_view', mode);
          }
        } catch (_) {}
        applyVisitorsView(gridContainer, switcher, mode);
      });
    });
  });
}

export function applyVisitorsView(gridContainer, switcher, mode) {
  var isList = mode === 'list';
  gridContainer.dataset.view = isList ? 'list' : 'grid';
  gridContainer.classList.toggle('profile-visitors-container--list', isList);
  gridContainer.classList.toggle('profile-visitors-container--grid', !isList);

  if (switcher) {
    switcher.querySelectorAll('[data-visitors-view]').forEach(function(btn) {
      var active = btn.dataset.visitorsView === mode;
      btn.classList.toggle('is-active', active);
      btn.classList.toggle('view-mode-btn--active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
  }
}

export function switchProfileTab(tabName, pushState = true, root = document) {
  if (!tabName || !/^[a-z0-9_-]+$/i.test(String(tabName))) return;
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

  var nav = tabsContainer ? tabsContainer.querySelector('.profile-tabs-nav, .tabs-nav') : null;
  if (nav && targetBtn) {
    scrollProfileTabIntoView(nav, targetBtn);
  }

  if (pushState && typeof window !== 'undefined' && window.history && typeof window.history.pushState === 'function') {
    var url = new URL(window.location.href);
    url.searchParams.set('tab', tabName);
    window.history.pushState({ tab: tabName }, '', url.toString());
  }

  if (targetPane.dataset.loaded === '1') {
    refreshTabPane(targetPane, tabName);
    return;
  }

  var profileId = getProfileUserId(container);
  var scopedKey = profileId + ':' + tabName;

  if (profileTabCache.has(scopedKey)) {
    var cached = profileTabCache.get(scopedKey);
    targetPane.innerHTML = cached;
    targetPane.dataset.loaded = '1';
    refreshTabPane(targetPane, tabName);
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
      targetPane.innerHTML = html;
      targetPane.dataset.loaded = '1';
      refreshTabPane(targetPane, tabName);
    })
    .catch(function(err) {
      if (err.name === 'AbortError') return;
      targetPane.innerHTML = '<div class="card p-6 text-center text-muted"><p class="mb-3">' + (targetPane.dataset.errorText || '') + '</p><button type="button" class="btn btn--sm btn--primary btn-retry-tab" data-tab="' + tabName + '"><i class="fa-solid fa-rotate-right mr-1.5"></i>' + (targetPane.dataset.retryText || '') + '</button></div>';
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

  initAvatarFallbacks(container);
  initImageLoader(container);
  initProfileVisitorsView(container);
  initProfileTabsScroller(container);

  var activePane = container.querySelector('.tab-pane.active[data-loaded="1"]');
  if (activePane && activePane.dataset.tab) {
    var profileId = getProfileUserId(container);
    profileTabCache.set(profileId + ':' + activePane.dataset.tab, activePane.innerHTML);
    refreshTabPane(activePane, activePane.dataset.tab);
  }

  var tabLinks = container.querySelectorAll('.tab-link[data-tab]');
  tabLinks.forEach(function(link) {
    if (link.__profileTabBound) return;
    link.__profileTabBound = true;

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

  document.addEventListener('app:pageReady', function(e) {
    initProfilePage(e.detail?.rootElement instanceof Element ? e.detail.rootElement : document);
  });

  document.addEventListener('app:beforePageChange', function() {
    if (activeTabAbortController) {
      activeTabAbortController.abort();
      activeTabAbortController = null;
    }
  });

  document.addEventListener('htmx:after:swap', function(e) {
    initProfilePage(e.target instanceof Element ? e.target : document);
  });

  document.addEventListener('app:historyRestored', function() {
    initProfilePage(document);
  });
}
