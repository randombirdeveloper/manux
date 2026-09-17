const formatNumber = (num) => {
  try {
    return new Intl.NumberFormat().format(num);
  } catch {
    return String(num);
  }
};

const escapeHtml = (str) => {
  if (str === null || str === undefined) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
};

const getInitials = (name) => {
  if (!name) return '??';
  const clean = String(name).replace(/^@/, '').trim();
  if (!clean) return '??';
  const converted = clean.replace(/i/g, 'İ').replace(/ı/g, 'I');
  return Array.from(converted).slice(0, 2).join('').toUpperCase();
};

const renderPodium = (topThree, i18n, sort = 'reputation') => {
  if (!topThree || topThree.length === 0) {
    return '';
  }

  const podiumOrder = [];
  if (topThree[1]) {
    podiumOrder.push({
      data: topThree[1],
      rank: 2,
      className: 'podium-card--second',
      medalClass: 'podium-medal--second',
      icon: 'fa-medal',
      badge: i18n.rank_2_badge || '#2 Silver',
    });
  }
  if (topThree[0]) {
    podiumOrder.push({
      data: topThree[0],
      rank: 1,
      className: 'podium-card--first',
      medalClass: 'podium-medal--first',
      icon: 'fa-crown',
      badge: i18n.rank_1_badge || '#1 Gold',
    });
  }
  if (topThree[2]) {
    podiumOrder.push({
      data: topThree[2],
      rank: 3,
      className: 'podium-card--third',
      medalClass: 'podium-medal--third',
      icon: 'fa-award',
      badge: i18n.rank_3_badge || '#3 Bronze',
    });
  }

  let html = '<div class="leaderboard-podium">';
  for (const p of podiumOrder) {
    const item = p.data;
    const username = item.username || '';
    const userId = item.user_id || 0;
    const reputation = formatNumber(item.reputation || 0);
    const threadsCount = formatNumber(item.threads_count || 0);
    const postsCount = formatNumber(item.posts_count || 0);
    const rankTitle = item.rank_title || '';
    const isAnonymous = !!item.is_anonymous;
    const initials = getInitials(username);
    const profileUrl = '/u/' + encodeURIComponent(username);

    html += `<div class="podium-card ${p.className}">`;
    html += `<div class="podium-medal ${p.medalClass}"><i class="fa-solid ${p.icon}"></i><span>${escapeHtml(p.badge)}</span></div>`;
    html += `<div class="leaderboard-podium__avatar">${escapeHtml(initials)}</div>`;

    if (isAnonymous) {
      html += `<span class="leaderboard-podium__name">${escapeHtml(username)}</span>`;
    } else {
      html += `<a href="${profileUrl}" class="leaderboard-podium__name">${escapeHtml(username)}</a>`;
    }

    if (rankTitle) {
      html += `<span class="leaderboard-badge">${escapeHtml(rankTitle)}</span>`;
    }

    html += `<div class="leaderboard-podium__points">`;
    if (sort === 'posts') {
      html += `<i class="fa-solid fa-comments text-cyan-500"></i>`;
      html += `<span>${postsCount}</span>`;
      html += `<span>${escapeHtml(i18n.posts || 'Posts')}</span>`;
    } else if (sort === 'threads') {
      html += `<i class="fa-solid fa-file-lines text-emerald-500"></i>`;
      html += `<span>${threadsCount}</span>`;
      html += `<span>${escapeHtml(i18n.threads || 'Threads')}</span>`;
    } else {
      html += `<i class="fa-solid fa-coins text-warning"></i>`;
      html += `<span>${reputation}</span>`;
      html += `<span>${escapeHtml(i18n.points || 'Reputation')}</span>`;
    }
    html += `</div>`;

    html += `<div class="leaderboard-podium__stats">`;
    html += `<span><i class="fa-solid fa-file-lines text-dim"></i> ${threadsCount} ${escapeHtml(i18n.threads || 'Threads')}</span>`;
    html += `<span><i class="fa-solid fa-comments text-dim"></i> ${postsCount} ${escapeHtml(i18n.posts || 'Posts')}</span>`;
    if (sort !== 'reputation') {
      html += `<span><i class="fa-solid fa-coins text-warning"></i> ${reputation}</span>`;
    }
    html += `</div>`;

    html += `</div>`;
  }
  html += '</div>';

  return html;
};

const renderTable = (leaderboard, i18n, sort = 'reputation') => {
  let html = '<div class="card overflow-hidden">';
  html += '<table class="table leaderboard-table m-0">';
  html += '<thead><tr>';
  html += `<th class="text-center w-16">${escapeHtml(i18n.rank || '#')}</th>`;
  html += `<th>${escapeHtml(i18n.member || 'Member')}</th>`;
  html += `<th class="leaderboard-col--stat ${sort === 'threads' ? 'leaderboard-col--active' : ''}">${escapeHtml(i18n.threads || 'Threads')}</th>`;
  html += `<th class="leaderboard-col--stat ${sort === 'posts' ? 'leaderboard-col--active' : ''}">${escapeHtml(i18n.posts || 'Posts')}</th>`;
  html += `<th class="text-right ${sort === 'reputation' ? 'leaderboard-col--active' : ''}">${escapeHtml(i18n.points || 'Reputation')}</th>`;
  html += '</tr></thead>';
  html += '<tbody>';

  leaderboard.forEach((entry, idx) => {
    const rank = entry.rank || (idx + 1);
    const username = entry.username || '';
    const userId = entry.user_id || 0;
    const reputation = formatNumber(entry.reputation || 0);
    const threadsCount = formatNumber(entry.threads_count || 0);
    const postsCount = formatNumber(entry.posts_count || 0);
    const rankTitle = entry.rank_title || '';
    const isAnonymous = !!entry.is_anonymous;
    const initials = getInitials(username);
    const profileUrl = '/u/' + encodeURIComponent(username);
    const rowClass = isAnonymous ? 'opacity-70' : '';

    const rankBadge = rank <= 3
      ? `<span class="leaderboard-rank-medal leaderboard-rank-medal--${rank}">${rank}</span>`
      : `<span class="text-muted font-mono font-bold text-xs">${rank}</span>`;

    html += `<tr class="${rowClass}">`;
    html += `<td class="text-center font-bold font-mono">${rankBadge}</td>`;
    html += `<td><div class="leaderboard-row__member">`;
    html += `<div class="leaderboard-row__avatar">${escapeHtml(initials)}</div>`;
    html += `<div class="leaderboard-row__info">`;

    if (isAnonymous) {
      html += `<span class="text-muted font-semibold">${escapeHtml(username)}</span>`;
    } else {
      html += `<a href="${profileUrl}" class="font-semibold hover:text-primary transition-colors">${escapeHtml(username)}</a>`;
    }

    if (rankTitle) {
      html += `<span class="leaderboard-badge">${escapeHtml(rankTitle)}</span>`;
    }

    html += `</div></div></td>`;
    html += `<td class="leaderboard-col--stat ${sort === 'threads' ? 'leaderboard-cell--active' : ''}">${threadsCount}</td>`;
    html += `<td class="leaderboard-col--stat ${sort === 'posts' ? 'leaderboard-cell--active' : ''}">${postsCount}</td>`;
    html += `<td class="text-right font-mono font-bold ${sort === 'reputation' ? 'text-primary' : 'text-muted'}">${reputation}</td>`;
    html += `</tr>`;
  });

  html += '</tbody></table></div>';
  return html;
};

const renderEmpty = (i18n) => {
  return `<div class="card p-12 text-center text-muted"><i class="fa-solid fa-trophy text-3xl mb-3 block text-dim"></i><p class="text-sm m-0">${escapeHtml(i18n.no_results || '')}</p></div>`;
};

let leaderboardPopstateBound = false;
let currentLoadDataFn = null;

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

  const updateButtons = () => {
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
  };

  const updateView = (period, sort, leaderboard) => {
    currentPeriod = period;
    currentSort = sort;
    updateButtons();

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
      const url = `${baseUrl}?period=${encodeURIComponent(period)}&sort=${encodeURIComponent(sort)}&ajax=1`;
      const response = await fetch(url, {
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json',
        },
      });

      if (!response.ok) {
        throw new Error('HTTP ' + response.status);
      }

      const data = await response.json();
      if (data.success && Array.isArray(data.leaderboard)) {
        updateView(period, sort, data.leaderboard);
        if (pushHistory) {
          window.history.pushState({ period, sort }, '', `${baseUrl}?period=${encodeURIComponent(period)}&sort=${encodeURIComponent(sort)}`);
        }
      }
    } catch {
      window.location.href = `${baseUrl}?period=${encodeURIComponent(period)}&sort=${encodeURIComponent(sort)}`;
    } finally {
      contentEl.classList.remove('is-loading');
    }
  };

  currentLoadDataFn = loadData;

  periodLinks.forEach(link => {
    if (link.dataset.leaderboardBound) return;
    link.dataset.leaderboardBound = 'true';

    link.addEventListener('click', (e) => {
      e.preventDefault();
      const period = link.dataset.period;
      if (period === currentPeriod) return;
      loadData(period, currentSort, true);
    });
  });

  sortLinks.forEach(link => {
    if (link.dataset.leaderboardBound) return;
    link.dataset.leaderboardBound = 'true';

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

  document.addEventListener('htmx:load', (e) => {
    initLeaderboard(e.target instanceof Element ? e.target : document);
  });

  document.addEventListener('htmx:afterSettle', (e) => {
    initLeaderboard(e.target instanceof Element ? e.target : document);
  });

  document.addEventListener('htmx:historyRestore', () => {
    initLeaderboard();
  });
}
