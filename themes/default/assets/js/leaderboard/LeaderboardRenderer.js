import { formatNumber, escapeHtml, getInitials } from './LeaderboardFormatters.js';

export function renderPodium(topThree, i18n, sort = 'reputation') {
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
    const reputation = formatNumber(item.reputation || 0);
    const threadsCount = formatNumber(item.threads_count || 0);
    const postsCount = formatNumber(item.posts_count || 0);
    const rankTitle = item.rank_title || '';
    const isAnonymous = !!item.is_anonymous;
    const initials = getInitials(username);
    const avatar = !isAnonymous ? (item.avatar_path || item.avatar || '') : '';
    const avatarHtml = avatar
      ? `<img src="${escapeHtml(avatar)}" alt="${escapeHtml(username)}" class="w-full h-full object-cover rounded-full avatar" data-media-type="avatar" loading="lazy">`
      : escapeHtml(initials);
    const userId = item.user_id || item.id || 0;
    const profileUrl = item.profile_url || (userId ? `/kullanici/${encodeURIComponent(username)}-${userId}` : '/u/' + encodeURIComponent(username));

    html += `<div class="podium-card ${p.className}">`;
    html += `<div class="podium-medal ${p.medalClass}"><i class="fa-solid ${p.icon}"></i><span>${escapeHtml(p.badge)}</span></div>`;
    html += `<div class="leaderboard-podium__avatar overflow-hidden" data-username="${escapeHtml(username)}">${avatarHtml}</div>`;

    if (isAnonymous) {
      html += `<span class="leaderboard-podium__name">${escapeHtml(username)}</span>`;
    } else {
      html += `<a href="${escapeHtml(profileUrl)}" class="leaderboard-podium__name">${escapeHtml(username)}</a>`;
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
}

export function renderTable(leaderboard, i18n, sort = 'reputation') {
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
    const reputation = formatNumber(entry.reputation || 0);
    const threadsCount = formatNumber(entry.threads_count || 0);
    const postsCount = formatNumber(entry.posts_count || 0);
    const rankTitle = entry.rank_title || '';
    const isAnonymous = !!entry.is_anonymous;
    const initials = getInitials(username);
    const avatar = !isAnonymous ? (entry.avatar_path || entry.avatar || '') : '';
    const avatarHtml = avatar
      ? `<img src="${escapeHtml(avatar)}" alt="${escapeHtml(username)}" class="w-full h-full object-cover avatar" data-media-type="avatar" loading="lazy">`
      : escapeHtml(initials);
    const entryUserId = entry.user_id || entry.id || 0;
    const profileUrl = entry.profile_url || (entryUserId ? `/kullanici/${encodeURIComponent(username)}-${entryUserId}` : '/u/' + encodeURIComponent(username));
    const rowClass = isAnonymous ? 'opacity-70' : '';

    const rankBadge = rank <= 3
      ? `<span class="leaderboard-rank-medal leaderboard-rank-medal--${rank}">${rank}</span>`
      : `<span class="text-muted font-mono font-bold text-xs">${rank}</span>`;

    html += `<tr class="${rowClass}">`;
    html += `<td class="text-center font-bold font-mono">${rankBadge}</td>`;
    html += `<td><div class="leaderboard-row__member">`;
    html += `<div class="leaderboard-row__avatar overflow-hidden" data-username="${escapeHtml(username)}">${avatarHtml}</div>`;
    html += `<div class="leaderboard-row__info">`;

    if (isAnonymous) {
      html += `<span class="text-muted font-semibold">${escapeHtml(username)}</span>`;
    } else {
      html += `<a href="${escapeHtml(profileUrl)}" class="font-semibold hover:text-primary transition-colors">${escapeHtml(username)}</a>`;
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
}

export function renderEmpty(i18n) {
  return `<div class="card p-12 text-center text-muted"><i class="fa-solid fa-trophy text-3xl mb-3 block text-dim"></i><p class="text-sm m-0">${escapeHtml(i18n.no_results || '')}</p></div>`;
}
