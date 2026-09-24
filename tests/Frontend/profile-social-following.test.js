import { describe, it, expect, beforeEach, vi } from 'vitest';
import fs from 'fs';
import path from 'path';

describe('profile social following actions', () => {
  const rawScript = fs.readFileSync(
    path.resolve(__dirname, '../../themes/default/assets/js/profile-social.js'),
    'utf-8'
  );

  beforeEach(() => {
    document.head.innerHTML = '<meta name="csrf-token" content="test-token" />';
    document.body.innerHTML = `
      <div id="test-profile">
        <button type="button"
                id="follow-btn"
                class="btn btn--primary btn--sm inline-flex items-center justify-center min-w-[120px]"
                data-action="follow-toggle"
                data-user-id="42"
                data-following="0"
                data-text-follow="Takip Et"
                data-text-unfollow="Takibi Bırak"
                data-error-text="Hata oluştu">
          <i class="w-4 text-center fa-solid fa-user-plus mr-1.5"></i>
          <span class="social-btn-label">Takip Et</span>
        </button>

        <span data-follower-count id="header-follower-count">10</span>
        <span data-tab-count="followers" id="tab-follower-count">10</span>
      </div>
    `;

    window.__appConfig = {
      api: {
        socialFollowTemplate: '/api/v1/users/:id/follow',
        socialUnfollowTemplate: '/api/v1/users/:id/unfollow',
      },
    };

    new Function(rawScript)();
  });

  it('updates follow status and counts from nested data payload on follow', async () => {
    global.fetch = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        success: true,
        data: {
          success: true,
          following: true,
          follower_count: 11,
          message: 'Followed successfully',
        },
      }),
    });

    window.initProfileSocial(document.getElementById('test-profile'));
    const btn = document.getElementById('follow-btn');
    const headerCount = document.getElementById('header-follower-count');
    const tabCount = document.getElementById('tab-follower-count');

    btn.dispatchEvent(new Event('click'));
    await new Promise((resolve) => setTimeout(resolve, 10));

    expect(btn.dataset.following).toBe('1');
    expect(btn.querySelector('.social-btn-label').textContent).toBe('Takibi Bırak');
    expect(btn.classList.contains('btn--outline')).toBe(true);
    expect(headerCount.textContent).toBe('11');
    expect(tabCount.textContent).toBe('11');
  });

  it('restores previous following state and count on api error', async () => {
    global.fetch = vi.fn().mockResolvedValue({
      ok: false,
      json: async () => ({
        success: false,
        error: 'Network failure',
      }),
    });

    window.initProfileSocial(document.getElementById('test-profile'));
    const btn = document.getElementById('follow-btn');
    const headerCount = document.getElementById('header-follower-count');

    btn.dispatchEvent(new Event('click'));
    await new Promise((resolve) => setTimeout(resolve, 10));

    expect(btn.dataset.following).toBe('0');
    expect(btn.querySelector('.social-btn-label').textContent).toBe('Takip Et');
    expect(headerCount.textContent).toBe('10');
    expect(btn.disabled).toBe(false);
  });
});
