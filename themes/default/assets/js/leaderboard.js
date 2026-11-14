import { renderPodium, renderTable, renderEmpty } from './leaderboard/LeaderboardRenderer.js';
import { fetchLeaderboardData } from './leaderboard/LeaderboardDataLoader.js';

let leaderboardPopstateBound = false;
let currentLoadDataFn = null;

function updateButtonStates(periodLinks, sortLinks, currentPeriod, currentSort, baseUrl) {
  periodLinks.forEach(link => {
    const isActive = link.dataset.period === currentPeriod;
    link.classList.toggle('leaderboard-filter-btn--active', isActive);
    link.setAttribute('aria-selected', isActive ? 'true' : 'false');
    link.href = `${baseUrl}?period=${encodeURIComponent(link.dataset.period)}&sort=${encodeURIComponent(currentSort)}`;
  });

  sortLinks.forEach(link => {
    const isActive = link.dataset.sort === currentSort;
    link.classList.toggle('leaderboard-sort-btn--active', isActive);
    link.setAttribute('aria-pressed', isActive ? 'true' : 'false');
    link.href = `${baseUrl}?period=${encodeURIComponent(currentPeriod)}&sort=${encodeURIComponent(link.dataset.sort)}`;
  });
}

export const initLeaderboard = (root = document) => {
  if (typeof document === 'undefined') return;

  const container = (root && root.querySelector) ? root.querySelector('#leaderboard-app') || document.getElementById('leaderboard-app') : document.getElementById('leaderboard-app');
  if (!container) return;

  let i18n = {};
  try {
    i18n = JSON.parse(container.dataset.i18n || '{}');
  } catch {
    i18n = {};
  }

  const contentEl = container.querySelector('#leaderboard-content') || document.getElementById('leaderboard-content');
  if (!contentEl) return;

  const periodLinks = container.querySelectorAll('.leaderboard-filter-btn[data-period]');
  const sortLinks = container.querySelectorAll('.leaderboard-sort-btn[data-sort]');

  let currentPeriod = container.dataset.initialPeriod || 'all_time';
  let currentSort = container.dataset.initialSort || 'reputation';
  const baseUrl = container.dataset.leaderboardUrl || window.location.pathname.split('?')[0] || '';

  const updateView = (period, sort, leaderboard) => {
    currentPeriod = period;
    currentSort = sort;
    updateButtonStates(periodLinks, sortLinks, currentPeriod, currentSort, baseUrl);

    if (!Array.isArray(leaderboard) || leaderboard.length === 0) {
      contentEl.innerHTML = renderEmpty(i18n);
      return;
    }

    const topThree = leaderboard.slice(0, 3);
    let html = '';
    if (topThree.length >= 3) {
      html += renderPodium(topThree, i18n, sort);
    }
    html += renderTable(leaderboard, i18n, sort);
    contentEl.innerHTML = html;
  };

  const loadData = async (period, sort, pushHistory = true) => {
    contentEl.classList.add('is-loading');
    try {
      const leaderboard = await fetchLeaderboardData(baseUrl, period, sort);
      updateView(period, sort, leaderboard);
      if (pushHistory) {
        window.history.pushState({ period, sort }, '', `${baseUrl}?period=${encodeURIComponent(period)}&sort=${encodeURIComponent(sort)}`);
      }
    } catch {
      window.location.href = `${baseUrl}?period=${encodeURIComponent(period)}&sort=${encodeURIComponent(sort)}`;
    } finally {
      contentEl.classList.remove('is-loading');
    }
  };

  currentLoadDataFn = loadData;

  periodLinks.forEach(link => {
    link.dataset.leaderboardBound = 'true';
    if (link.__leaderboardBound) return;
    link.__leaderboardBound = true;

    link.addEventListener('click', (e) => {
      e.preventDefault();
      const period = link.dataset.period;
      if (period === currentPeriod) return;
      loadData(period, currentSort, true);
    });
  });

  sortLinks.forEach(link => {
    link.dataset.leaderboardBound = 'true';
    if (link.__leaderboardBound) return;
    link.__leaderboardBound = true;

    link.addEventListener('click', (e) => {
      e.preventDefault();
      const sort = link.dataset.sort;
      if (sort === currentSort) return;
      loadData(currentPeriod, sort, true);
    });
  });

  if (!leaderboardPopstateBound && typeof window !== 'undefined') {
    leaderboardPopstateBound = true;
    window.addEventListener('popstate', (e) => {
      const el = document.getElementById('leaderboard-app');
      if (!el) return;
      const urlParams = new URL(window.location.href).searchParams;
      const period = (e.state && e.state.period) || urlParams.get('period') || 'all_time';
      const sort = (e.state && e.state.sort) || urlParams.get('sort') || 'reputation';
      if (typeof currentLoadDataFn === 'function') {
        currentLoadDataFn(period, sort, false);
      }
    });
  }
};

if (typeof window !== 'undefined') {
  window.initLeaderboard = initLeaderboard;
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initLeaderboard());
  } else {
    initLeaderboard();
  }

  document.addEventListener('app:pageReady', (e) => {
    initLeaderboard(e.detail?.rootElement instanceof Element ? e.detail.rootElement : document);
  });

  document.addEventListener('htmx:after:init', (e) => {
    initLeaderboard(e.target instanceof Element ? e.target : document);
  });

  document.addEventListener('htmx:after:settle', (e) => {
    initLeaderboard(e.target instanceof Element ? e.target : document);
  });

  document.addEventListener('app:historyRestored', () => {
    initLeaderboard();
  });
}
