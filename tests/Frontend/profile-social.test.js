import { describe, it, expect, beforeEach, vi } from 'vitest';
import fs from 'fs';
import path from 'path';

describe('profile social interactions', () => {
    const rawScript = fs.readFileSync(
        path.resolve(__dirname, '../../themes/default/assets/js/profile-social.js'),
        'utf-8'
    );

    beforeEach(() => {
        document.head.innerHTML = '<meta name="csrf-token" content="mock-token">';
        document.body.innerHTML = `
            <div class="profile-hero">
                <div class="profile-cover" id="profile-cover-banner" data-gradient="sunset_blaze" data-cover-type="gradient">
                    <div class="profile-cover__img-wrap" id="profile-cover-img-wrap">
                        <img src="" id="profile-cover-img" />
                    </div>
                    <div class="profile-cover__edit-btn-wrap">
                        <button type="button" class="btn btn--outline btn--sm" id="btn-toggle-cover-picker" aria-expanded="false">
                            <span>Change Cover</span>
                        </button>
                    </div>
                </div>

                <div class="profile-avatar-wrap">
                    <img src="" id="profile-avatar-img" class="hidden" />
                    <div id="profile-avatar-fallback">AA</div>
                    <label for="profile-avatar-input" class="profile-avatar-upload-overlay">
                        <input type="file" id="profile-avatar-input" name="avatar" class="sr-only" />
                    </label>
                </div>

                <div class="profile-cover-picker-panel hidden" id="profile-cover-picker-panel">
                    <button type="button" id="btn-close-cover-picker">Close</button>
                    <div class="profile-cover-tabs">
                        <button type="button" class="profile-cover-tab-btn btn--primary is-active" data-cover-tab="anime-manga">Anime & Manga</button>
                        <button type="button" class="profile-cover-tab-btn btn--outline" data-cover-tab="gradients">Gradients</button>
                    </div>
                    <div id="profile-cover-tab-anime-manga" class="profile-cover-tab-pane">
                        <button type="button" class="profile-banner-filter-btn btn--primary" data-category="all">All</button>
                        <button type="button" class="profile-banner-filter-btn btn--outline" data-category="anime">Anime</button>
                        <button type="button" class="profile-banner-filter-btn btn--outline" data-category="manga">Manga</button>
                        <div id="profile-banner-presets-container">
                            <button type="button" class="profile-banner-preset-btn" data-category="anime" data-preset-slug="naruto_valley" data-title="Naruto Valley"></button>
                            <button type="button" class="profile-banner-preset-btn" data-category="manga" data-preset-slug="berserk_eclipse" data-title="Berserk Eclipse"></button>
                        </div>
                    </div>
                    <div id="profile-cover-tab-gradients" class="profile-cover-tab-pane hidden">
                        <div class="gradient-picker-grid">
                            <button type="button" class="gradient-picker-item is-active" data-gradient-key="sunset_blaze"></button>
                            <button type="button" class="gradient-picker-item" data-gradient-key="cyber_neon"></button>
                        </div>
                    </div>
                    <input type="file" id="profile-cover-input" name="cover" class="sr-only" />
                    <button type="button" id="btn-remove-custom-cover" class="hidden">Remove</button>
                </div>

                <button type="button" class="btn btn--primary btn--sm" data-action="follow-toggle"
                    data-user-id="42" data-following="0"
                    data-text-follow="Follow" data-text-unfollow="Unfollow">
                    <i class="fa-solid fa-user-plus mr-1.5"></i>
                    <span class="social-btn-label">Follow</span>
                </button>
                <span data-follower-count>5</span>

                <button type="button" class="btn btn--outline btn--sm" data-action="friend-request"
                    data-user-id="42" data-text-pending="Pending">
                    <span class="social-btn-label">Add Friend</span>
                </button>

                <div class="profile-requests-list">
                    <div class="profile-request-item" id="req-item-1">
                        <span>Alice</span>
                        <button type="button" data-action="friend-accept" data-request-id="101">Accept</button>
                    </div>
                </div>

                <form id="profile-privacy-form" data-error-text="Failed">
                    <select name="dm_privacy">
                        <option value="everyone">Everyone</option>
                        <option value="friends" selected>Friends</option>
                    </select>
                    <select name="birthday_visibility">
                        <option value="nobody" selected>Nobody</option>
                    </select>
                    <input type="date" name="birthday" value="1992-04-10" />
                    <input type="checkbox" name="show_profile_visitors" value="1" checked />
                    <button type="submit">Save</button>
                </form>
            </div>
        `;

        window.Swal = {
            fire: vi.fn().mockResolvedValue({ isConfirmed: true }),
        };

        new Function(rawScript)();
        document.dispatchEvent(new Event('DOMContentLoaded'));
    });

    it('toggles follow state and updates follower count on success', async () => {
        const btn = document.querySelector('[data-action="follow-toggle"]');
        const countEl = document.querySelector('[data-follower-count]');

        globalThis.fetch = vi.fn().mockResolvedValue({
            ok: true,
            json: async () => ({
                success: true,
                following: true,
                follower_count: 6,
                message: 'Followed',
            }),
        });

        btn.click();
        await new Promise((r) => setTimeout(r, 10));

        expect(btn.dataset.following).toBe('1');
        expect(btn.querySelector('.social-btn-label').textContent).toBe('Unfollow');
        expect(countEl.textContent).toBe('6');
    });

    it('updates friend button state to pending on successful friend request', async () => {
        const btn = document.querySelector('[data-action="friend-request"]');

        globalThis.fetch = vi.fn().mockResolvedValue({
            ok: true,
            json: async () => ({
                success: true,
                message: 'Request sent',
            }),
        });

        btn.click();
        await new Promise((r) => setTimeout(r, 10));

        expect(btn.querySelector('.social-btn-label').textContent).toBe('Pending');
        expect(btn.classList.contains('btn--ghost')).toBe(true);
    });

    it('removes request item from list on friend accept', async () => {
        const acceptBtn = document.querySelector('[data-action="friend-accept"]');

        globalThis.fetch = vi.fn().mockResolvedValue({
            ok: true,
            json: async () => ({
                success: true,
                message: 'Accepted',
            }),
        });

        acceptBtn.click();
        await new Promise((r) => setTimeout(r, 10));

        expect(document.getElementById('req-item-1')).toBeNull();
    });

    it('extracts correct payload from privacy settings form', () => {
        const form = document.getElementById('profile-privacy-form');
        const formData = new FormData(form);

        const payload = {
            dm_privacy: formData.get('dm_privacy'),
            birthday_visibility: formData.get('birthday_visibility'),
            show_profile_visitors: formData.get('show_profile_visitors') ? 1 : 0,
        };

        expect(payload.dm_privacy).toBe('friends');
        expect(payload.birthday_visibility).toBe('nobody');
        expect(payload.show_profile_visitors).toBe(1);
        expect(formData.get('birthday')).toBe('1992-04-10');
    });

    it('toggles cover picker panel visibility on button clicks', () => {
        const toggleBtn = document.getElementById('btn-toggle-cover-picker');
        const closeBtn = document.getElementById('btn-close-cover-picker');
        const panel = document.getElementById('profile-cover-picker-panel');

        toggleBtn.click();
        expect(panel.classList.contains('hidden')).toBe(false);
        expect(toggleBtn.getAttribute('aria-expanded')).toBe('true');

        closeBtn.click();
        expect(panel.classList.contains('hidden')).toBe(true);
        expect(toggleBtn.getAttribute('aria-expanded')).toBe('false');
    });

    it('updates cover banner gradient on swatch click', async () => {
        const swatch = document.querySelector('.gradient-picker-item[data-gradient-key="cyber_neon"]');
        const banner = document.getElementById('profile-cover-banner');

        globalThis.fetch = vi.fn().mockResolvedValue({
            ok: true,
            json: async () => ({
                success: true,
                cover_type: 'gradient',
                cover_gradient: 'cyber_neon',
                message: 'Cover updated',
            }),
        });

        swatch.click();
        await new Promise((r) => setTimeout(r, 10));

        expect(banner.dataset.gradient).toBe('cyber_neon');
        expect(banner.dataset.coverType).toBe('gradient');
        expect(swatch.classList.contains('is-active')).toBe(true);
    });

    it('reverts custom cover to gradient on remove cover button click', async () => {
        const btnRemove = document.getElementById('btn-remove-custom-cover');
        const banner = document.getElementById('profile-cover-banner');
        btnRemove.classList.remove('hidden');

        globalThis.fetch = vi.fn().mockResolvedValue({
            ok: true,
            json: async () => ({
                success: true,
                cover_type: 'gradient',
                cover_gradient: 'sunset_blaze',
                message: 'Cover reverted',
            }),
        });

        btnRemove.click();
        await new Promise((r) => setTimeout(r, 10));

        expect(banner.dataset.gradient).toBe('sunset_blaze');
        expect(banner.dataset.coverType).toBe('gradient');
        expect(btnRemove.classList.contains('hidden')).toBe(true);
    });

    it('updates cover image on file upload', async () => {
        const input = document.getElementById('profile-cover-input');
        const banner = document.getElementById('profile-cover-banner');
        const img = document.getElementById('profile-cover-img');

        globalThis.fetch = vi.fn().mockResolvedValue({
            ok: true,
            json: async () => ({
                success: true,
                cover_type: 'image',
                cover_url: '/uploads/users/covers/cover_test.webp',
                message: 'Cover image uploaded',
            }),
        });

        const file = new File(['dummy'], 'cover.png', { type: 'image/png' });
        Object.defineProperty(input, 'files', {
            value: [file],
            writable: true,
        });

        input.dispatchEvent(new Event('change'));
        await new Promise((r) => setTimeout(r, 10));

        expect(banner.dataset.coverType).toBe('image');
        expect(img.src).toContain('/uploads/users/covers/cover_test.webp');
    });

    it('updates avatar image and hides fallback on file upload', async () => {
        const input = document.getElementById('profile-avatar-input');
        const img = document.getElementById('profile-avatar-img');
        const fallback = document.getElementById('profile-avatar-fallback');

        globalThis.fetch = vi.fn().mockResolvedValue({
            ok: true,
            json: async () => ({
                success: true,
                avatar_url: '/uploads/users/avatars/avatar_test.webp',
                message: 'Avatar updated',
            }),
        });

        const file = new File(['dummy'], 'avatar.png', { type: 'image/png' });
        Object.defineProperty(input, 'files', {
            value: [file],
            writable: true,
        });

        input.dispatchEvent(new Event('change'));
        await new Promise((r) => setTimeout(r, 10));

        expect(img.src).toContain('/uploads/users/avatars/avatar_test.webp');
        expect(img.classList.contains('hidden')).toBe(false);
        expect(fallback.classList.contains('hidden')).toBe(true);
    });

    it('remains idempotent and does not bind duplicate event listeners on HTMX lifecycle events', async () => {
        document.dispatchEvent(new CustomEvent('htmx:afterSwap', { detail: { target: document.body } }));
        document.dispatchEvent(new CustomEvent('htmx:afterSettle', { detail: { target: document.body } }));
        document.dispatchEvent(new CustomEvent('htmx:historyRestore'));

        const btn = document.querySelector('[data-action="follow-toggle"]');
        const countEl = document.querySelector('[data-follower-count]');

        const fetchSpy = vi.fn().mockResolvedValue({
            ok: true,
            json: async () => ({
                success: true,
                following: true,
                follower_count: 6,
                message: 'Followed',
            }),
        });
        globalThis.fetch = fetchSpy;

        btn.click();
        await new Promise((r) => setTimeout(r, 10));

        expect(fetchSpy).toHaveBeenCalledTimes(1);
        expect(btn.dataset.following).toBe('1');
        expect(countEl.textContent).toBe('6');
    });

    it('switches cover tabs between anime-manga and gradients in profile modal', async () => {
        const animeTabBtn = document.querySelector('.profile-cover-tab-btn[data-cover-tab="anime-manga"]');
        const gradientsTabBtn = document.querySelector('.profile-cover-tab-btn[data-cover-tab="gradients"]');
        const animePane = document.getElementById('profile-cover-tab-anime-manga');
        const gradientsPane = document.getElementById('profile-cover-tab-gradients');

        gradientsTabBtn.click();
        expect(gradientsTabBtn.classList.contains('is-active')).toBe(true);
        expect(animeTabBtn.classList.contains('is-active')).toBe(false);
        expect(gradientsPane.classList.contains('hidden')).toBe(false);
        expect(animePane.classList.contains('hidden')).toBe(true);

        animeTabBtn.click();
        expect(animeTabBtn.classList.contains('is-active')).toBe(true);
        expect(gradientsTabBtn.classList.contains('is-active')).toBe(false);
        expect(animePane.classList.contains('hidden')).toBe(false);
        expect(gradientsPane.classList.contains('hidden')).toBe(true);
    });

    it('filters profile banner presets by category in profile modal', async () => {
        const animeFilterBtn = document.querySelector('.profile-banner-filter-btn[data-category="anime"]');
        const allFilterBtn = document.querySelector('.profile-banner-filter-btn[data-category="all"]');
        const animeItem = document.querySelector('.profile-banner-preset-btn[data-preset-slug="naruto_valley"]');
        const mangaItem = document.querySelector('.profile-banner-preset-btn[data-preset-slug="berserk_eclipse"]');

        animeFilterBtn.click();
        expect(animeItem.classList.contains('hidden')).toBe(false);
        expect(mangaItem.classList.contains('hidden')).toBe(true);

        allFilterBtn.click();
        expect(animeItem.classList.contains('hidden')).toBe(false);
        expect(mangaItem.classList.contains('hidden')).toBe(false);
    });

    it('selects a profile banner preset and updates cover banner and image', async () => {
        const bannerBtn = document.querySelector('.profile-banner-preset-btn[data-preset-slug="naruto_valley"]');
        const banner = document.getElementById('profile-cover-banner');
        const img = document.getElementById('profile-cover-img');
        const removeBtn = document.getElementById('btn-remove-custom-cover');

        globalThis.fetch = vi.fn().mockResolvedValue({
            ok: true,
            json: async () => ({
                success: true,
                cover_url: '/assets/media/presets/covers/naruto_valley.svg',
                message: 'Cover updated',
            }),
        });

        bannerBtn.click();
        await new Promise((r) => setTimeout(r, 10));

        expect(globalThis.fetch).toHaveBeenCalledWith('/api/v1/social/cover/preset', expect.objectContaining({
            method: 'POST',
            body: JSON.stringify({ preset: 'naruto_valley', csrf_token: 'mock-token' }),
        }));
        expect(banner.dataset.coverType).toBe('image');
        expect(img.src).toContain('/assets/media/presets/covers/naruto_valley.svg');
        expect(bannerBtn.classList.contains('is-active')).toBe(true);
        expect(bannerBtn.querySelector('.profile-banner-check-badge')).not.toBeNull();
        expect(removeBtn.classList.contains('hidden')).toBe(false);
    });
});
