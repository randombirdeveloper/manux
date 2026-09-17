import { describe, it, expect, beforeEach, vi } from 'vitest';
import { initLeaderboard } from '../../themes/default/assets/js/leaderboard.js';

describe('Leaderboard Lifecycle and Listener Idempotency', () => {
  beforeEach(() => {
    document.body.innerHTML = `
      <div id="leaderboard-app" data-initial-period="all_time" data-initial-sort="reputation" data-i18n="{}">
        <div class="leaderboard-filters">
          <a href="#" class="leaderboard-filter-btn leaderboard-filter-btn--active" data-period="all_time">All Time</a>
          <a href="#" class="leaderboard-filter-btn" data-period="monthly">Monthly</a>
          <a href="#" class="leaderboard-sort-btn leaderboard-sort-btn--active" data-sort="reputation">Reputation</a>
          <a href="#" class="leaderboard-sort-btn" data-sort="posts">Posts</a>
        </div>
        <div id="leaderboard-content">
          <div class="table">Initial Rows</div>
        </div>
      </div>
    `;
  });

  it('marks buttons with data-leaderboard-bound on init', () => {
    initLeaderboard();

    const periodLinks = document.querySelectorAll('.leaderboard-filter-btn');
    const sortLinks = document.querySelectorAll('.leaderboard-sort-btn');

    periodLinks.forEach(link => {
      expect(link.dataset.leaderboardBound).toBe('true');
    });

    sortLinks.forEach(link => {
      expect(link.dataset.leaderboardBound).toBe('true');
    });
  });

  it('calling initLeaderboard repeatedly is idempotent', () => {
    initLeaderboard();
    initLeaderboard();
    initLeaderboard();

    const link = document.querySelector('.leaderboard-filter-btn[data-period="monthly"]');
    expect(link.dataset.leaderboardBound).toBe('true');
  });

  it('re-initializes newly swapped leaderboard content upon HTMX events', () => {
    initLeaderboard();

    // Simulate HTMX swapping in new content
    const container = document.getElementById('leaderboard-app');
    container.innerHTML = `
      <div class="leaderboard-filters">
        <a href="#" class="leaderboard-filter-btn" id="new-btn" data-period="weekly">Weekly</a>
      </div>
      <div id="leaderboard-content"><div>New Table</div></div>
    `;

    document.dispatchEvent(new CustomEvent('htmx:load', { target: container }));

    const newBtn = document.getElementById('new-btn');
    expect(newBtn.dataset.leaderboardBound).toBe('true');
  });
});
