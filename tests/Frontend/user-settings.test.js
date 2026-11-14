import { describe, it, expect, beforeEach, vi } from 'vitest';
import '../../themes/default/assets/js/user-settings.js';

describe('user settings management interactions', () => {
    beforeEach(() => {
        document.head.innerHTML = '<meta name="csrf-token" content="mock-settings-token">';
        document.body.innerHTML = `
            <div id="profile-general-settings">
                <form id="general-info-form" data-ajax-profile-form method="POST" action="/api/v1/user/profile">
                    <input type="hidden" name="csrf_token" value="mock-settings-token" />
                    <input type="hidden" name="version" value="3" />
                    <input type="text" name="username" value="testuser" />
                    <input type="text" name="custom_title" value="Pro Member" />
                    <button type="submit" id="btn-submit-general">Save</button>
                </form>

                <div id="cover-preview-box" class="profile-cover" data-gradient="sunset_blaze" data-cover-type="gradient">
                    <div class="profile-cover__img-wrap hidden" id="appearance-cover-img-wrap">
                        <img src="" id="appearance-cover-img" />
                    </div>
                </div>

                <div class="cover-preset-tabs">
                    <button type="button" class="cover-preset-tab-btn btn--outline" data-tab="anime-manga" aria-selected="false">Anime & Manga</button>
                    <button type="button" class="cover-preset-tab-btn is-active btn--primary" data-tab="gradients" aria-selected="true">Gradients</button>
                </div>
                <div id="cover-tab-pane-anime-manga" class="cover-tab-pane hidden">
                    <button type="button" class="banner-filter-btn btn--primary" data-category="all">All</button>
                    <button type="button" class="banner-filter-btn btn--outline" data-category="anime">Anime</button>
                    <button type="button" class="banner-filter-btn btn--outline" data-category="manga">Manga</button>
                    <div id="banner-presets-container">
                        <button type="button" class="banner-preset-select-btn" data-category="anime" data-preset-slug="naruto_valley" data-endpoint="/api/v1/social/cover/preset"></button>
                        <button type="button" class="banner-preset-select-btn" data-category="manga" data-preset-slug="berserk_eclipse" data-endpoint="/api/v1/social/cover/preset"></button>
                    </div>
                </div>
                <div id="cover-tab-pane-gradients" class="cover-tab-pane">
                    <div class="gradient-grid">
                        <button type="button" class="cover-gradient-preset-btn border-primary" data-preset-key="sunset_blaze">
                            <span class="absolute top-1 right-1"></span>
                        </button>
                        <button type="button" class="cover-gradient-preset-btn border-transparent" data-preset-key="ocean_depths"></button>
                    </div>
                </div>

                <form id="avatar-upload-form">
                    <input type="file" id="avatar-file-input" name="avatar" />
                    <button type="button" id="btn-remove-avatar" data-confirm="Remove avatar?" data-swal-confirm-yes="Yes" data-swal-confirm-no="No">Remove</button>
                </form>

                <img id="appearance-avatar-preview" src="" class="hidden" />
                <div id="appearance-avatar-fallback">TU</div>

                <div class="avatar-preset-tabs">
                    <button type="button" class="avatar-preset-tab-btn is-active btn--primary" data-gender="male" aria-selected="true">Male</button>
                    <button type="button" class="avatar-preset-tab-btn btn--outline" data-gender="female" aria-selected="false">Female</button>
                    <button type="button" class="avatar-preset-tab-btn btn--outline" data-gender="other" aria-selected="false">Other</button>
                </div>
                <div id="avatar-active-name">Naruto Uzumaki</div>
                <div class="avatar-presets-grid" id="avatar-presets-container">
                    <div class="avatar-preset-item" data-gender="male">
                        <button type="button" class="avatar-preset-select-btn is-active border-primary" data-preset-slug="naruto" data-preset-name="Naruto Uzumaki" data-gender="male" data-endpoint="/api/v1/social/avatar/preset">
                            <span class="avatar-preset-check-badge">✓</span>
                        </button>
                    </div>
                    <div class="avatar-preset-item hidden" data-gender="female">
                        <button type="button" class="avatar-preset-select-btn" data-preset-slug="hinata" data-preset-name="Hinata Hyuga" data-gender="female" data-endpoint="/api/v1/social/avatar/preset"></button>
                    </div>
                    <div class="avatar-preset-item hidden" data-gender="other">
                        <button type="button" class="avatar-preset-select-btn" data-preset-slug="rimuru" data-preset-name="Rimuru Tempest" data-gender="other" data-endpoint="/api/v1/social/avatar/preset"></button>
                    </div>
                </div>

                <button type="button" id="btn-resend-email-change">Resend</button>
                <button type="button" id="btn-cancel-email-change" data-confirm="Cancel?" data-swal-confirm-yes="Yes" data-swal-confirm-no="No">Cancel</button>

                <div id="pending-friends-section">
                    <div id="pending-requests-list">
                        <div class="profile-item-card" id="pending-req-88">
                            <button type="button" data-action="friend-accept" data-user-id="88" data-endpoint="/api/v1/social/friends/88/accept">Accept</button>
                            <button type="button" data-action="friend-reject" data-user-id="88" data-endpoint="/api/v1/social/friends/88/reject">Reject</button>
                        </div>
                    </div>
                </div>

                <div id="friends-list-container">
                    <div class="profile-item-card" id="friend-item-99">
                        <button type="button" data-action="friend-remove" data-user-id="99" data-endpoint="/api/v1/social/friends/99/remove" data-confirm="Remove?" data-swal-confirm-yes="Yes" data-swal-confirm-no="No">Remove</button>
                    </div>
                </div>
                <div id="friends-empty-state" class="hidden">No friends</div>
                <span id="friends-count-badge">1</span>
                <span data-pending-friend-count>1</span>
            </div>
        `;

        window.Swal = {
            fire: vi.fn().mockResolvedValue({ isConfirmed: true }),
        };

        if (typeof window.initUserSettings === 'function') {
            window.initUserSettings();
        }
    });

    it('submits profile form with json payload and updates version on success', async () => {
        const form = document.getElementById('general-info-form');

        globalThis.fetch = vi.fn().mockResolvedValue({
            ok: true,
            status: 200,
            json: async () => ({
                success: true,
                message: 'Profile updated',
                user: {
                    version: 4,
                    custom_title: 'Pro Member',
                },
            }),
        });

        form.dispatchEvent(new Event('submit', { cancelable: true }));
        await new Promise((r) => setTimeout(r, 10));

        expect(globalThis.fetch).toHaveBeenCalledWith('/api/v1/user/profile', expect.objectContaining({
            method: 'POST',
            headers: expect.objectContaining({
                'Content-Type': 'application/json',
                'X-CSRF-Token': 'mock-settings-token',
            }),
        }));

        expect(form.querySelector('input[name="version"]').value).toBe('4');
    });

    it('switches gradient preset on click and updates preview box dataset', async () => {
        const targetPresetBtn = document.querySelector('.cover-gradient-preset-btn[data-preset-key="ocean_depths"]');
        const previewBox = document.getElementById('cover-preview-box');

        globalThis.fetch = vi.fn().mockResolvedValue({
            ok: true,
            status: 200,
            json: async () => ({
                success: true,
                cover_type: 'gradient',
                cover_gradient: 'ocean_depths',
                message: 'Cover updated',
            }),
        });

        targetPresetBtn.click();
        await new Promise((r) => setTimeout(r, 10));

        expect(previewBox.dataset.gradient).toBe('ocean_depths');
        expect(previewBox.dataset.coverType).toBe('gradient');
        expect(targetPresetBtn.classList.contains('border-primary')).toBe(true);
    });

    it('handles friend accept action and removes item from pending list', async () => {
        const acceptBtn = document.querySelector('[data-action="friend-accept"][data-user-id="88"]');

        globalThis.fetch = vi.fn().mockResolvedValue({
            ok: true,
            status: 200,
            json: async () => ({
                success: true,
                message: 'Friend request accepted',
            }),
        });

        acceptBtn.click();
        await new Promise((r) => setTimeout(r, 10));

        expect(document.getElementById('pending-req-88')).toBeNull();
    });

    it('handles friend remove action and decrements friend count badge', async () => {
        const removeBtn = document.querySelector('[data-action="friend-remove"][data-user-id="99"]');

        globalThis.fetch = vi.fn().mockResolvedValue({
            ok: true,
            status: 200,
            json: async () => ({
                success: true,
                message: 'Friend removed',
            }),
        });

        removeBtn.click();
        await new Promise((r) => setTimeout(r, 10));

        expect(document.getElementById('friend-item-99')).toBeNull();
        expect(document.getElementById('friends-count-badge').textContent).toBe('0');
        expect(document.getElementById('friends-empty-state').classList.contains('hidden')).toBe(false);
    });

    it('switches avatar tabs and filters avatar items by gender', async () => {
        const femaleTabBtn = document.querySelector('.avatar-preset-tab-btn[data-gender="female"]');
        const maleTabBtn = document.querySelector('.avatar-preset-tab-btn[data-gender="male"]');
        const otherTabBtn = document.querySelector('.avatar-preset-tab-btn[data-gender="other"]');

        const maleItem = document.querySelector('.avatar-preset-item[data-gender="male"]');
        const femaleItem = document.querySelector('.avatar-preset-item[data-gender="female"]');
        const otherItem = document.querySelector('.avatar-preset-item[data-gender="other"]');

        expect(maleItem.classList.contains('hidden')).toBe(false);
        expect(femaleItem.classList.contains('hidden')).toBe(true);
        expect(otherItem.classList.contains('hidden')).toBe(true);

        femaleTabBtn.click();
        await new Promise((r) => setTimeout(r, 10));

        expect(femaleTabBtn.classList.contains('is-active')).toBe(true);
        expect(maleTabBtn.classList.contains('is-active')).toBe(false);
        expect(femaleItem.classList.contains('hidden')).toBe(false);
        expect(maleItem.classList.contains('hidden')).toBe(true);
        expect(otherItem.classList.contains('hidden')).toBe(true);

        otherTabBtn.click();
        await new Promise((r) => setTimeout(r, 10));

        expect(otherTabBtn.classList.contains('is-active')).toBe(true);
        expect(femaleTabBtn.classList.contains('is-active')).toBe(false);
        expect(otherItem.classList.contains('hidden')).toBe(false);
        expect(femaleItem.classList.contains('hidden')).toBe(true);
        expect(maleItem.classList.contains('hidden')).toBe(true);
    });

    it('selects preset avatar and updates check badge and active name', async () => {
        const hinataBtn = document.querySelector('.avatar-preset-select-btn[data-preset-slug="hinata"]');
        const activeNameSpan = document.getElementById('avatar-active-name');

        globalThis.fetch = vi.fn().mockResolvedValue({
            ok: true,
            status: 200,
            json: async () => ({
                success: true,
                message: 'Avatar updated',
                avatar_url: '/assets/media/presets/avatars/hinata.svg',
            }),
        });

        hinataBtn.click();
        await new Promise((r) => setTimeout(r, 10));

        expect(globalThis.fetch).toHaveBeenCalledWith('/api/v1/social/avatar/preset', expect.objectContaining({
            method: 'POST',
            body: JSON.stringify({ preset: 'hinata', csrf_token: 'mock-settings-token' }),
        }));
        expect(hinataBtn.classList.contains('is-active')).toBe(true);
        expect(hinataBtn.querySelector('.avatar-preset-check-badge')).not.toBeNull();
        expect(activeNameSpan.textContent).toBe('Hinata Hyuga');
    });

    it('remains idempotent and prevents duplicate bindings on HTMX swaps and history restore', async () => {
        document.dispatchEvent(new CustomEvent('htmx:after:swap', { detail: { target: document.body } }));
        document.dispatchEvent(new CustomEvent('htmx:after:settle', { detail: { target: document.body } }));
        document.dispatchEvent(new CustomEvent('app:historyRestored'));

        const form = document.getElementById('general-info-form');
        const fetchSpy = vi.fn().mockResolvedValue({
            ok: true,
            status: 200,
            json: async () => ({
                success: true,
                message: 'Profile updated',
                user: {
                    version: 4,
                    custom_title: 'Pro Member',
                },
            }),
        });
        globalThis.fetch = fetchSpy;

        form.dispatchEvent(new Event('submit', { cancelable: true }));
        await new Promise((r) => setTimeout(r, 10));

        expect(fetchSpy).toHaveBeenCalledTimes(1);
    });

    it('switches cover tabs between anime-manga and gradients in user settings', async () => {
        const animeTabBtn = document.querySelector('.cover-preset-tab-btn[data-tab="anime-manga"]');
        const gradientsTabBtn = document.querySelector('.cover-preset-tab-btn[data-tab="gradients"]');
        const animePane = document.getElementById('cover-tab-pane-anime-manga');
        const gradientsPane = document.getElementById('cover-tab-pane-gradients');

        animeTabBtn.click();
        expect(animeTabBtn.classList.contains('is-active')).toBe(true);
        expect(gradientsTabBtn.classList.contains('is-active')).toBe(false);
        expect(animePane.classList.contains('hidden')).toBe(false);
        expect(gradientsPane.classList.contains('hidden')).toBe(true);

        gradientsTabBtn.click();
        expect(gradientsTabBtn.classList.contains('is-active')).toBe(true);
        expect(animeTabBtn.classList.contains('is-active')).toBe(false);
        expect(gradientsPane.classList.contains('hidden')).toBe(false);
        expect(animePane.classList.contains('hidden')).toBe(true);
    });

    it('filters banner presets by category in user settings', async () => {
        const animeFilterBtn = document.querySelector('.banner-filter-btn[data-category="anime"]');
        const allFilterBtn = document.querySelector('.banner-filter-btn[data-category="all"]');
        const animeItem = document.querySelector('.banner-preset-select-btn[data-preset-slug="naruto_valley"]');
        const mangaItem = document.querySelector('.banner-preset-select-btn[data-preset-slug="berserk_eclipse"]');

        animeFilterBtn.click();
        expect(animeItem.classList.contains('hidden')).toBe(false);
        expect(mangaItem.classList.contains('hidden')).toBe(true);

        allFilterBtn.click();
        expect(animeItem.classList.contains('hidden')).toBe(false);
        expect(mangaItem.classList.contains('hidden')).toBe(false);
    });

    it('handles document click delegation for cover preset tabs', async () => {
        const animeTabBtn = document.querySelector('.cover-preset-tab-btn[data-tab="anime-manga"]');
        const animePane = document.getElementById('cover-tab-pane-anime-manga');
        const gradientsPane = document.getElementById('cover-tab-pane-gradients');

        const span = document.createElement('span');
        span.textContent = 'Nested Anime';
        animeTabBtn.appendChild(span);

        span.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));

        expect(animeTabBtn.classList.contains('is-active')).toBe(true);
        expect(animePane.classList.contains('hidden')).toBe(false);
        expect(gradientsPane.classList.contains('hidden')).toBe(true);
    });

    it('handles document click delegation for banner category filter buttons', async () => {
        const mangaFilterBtn = document.querySelector('.banner-filter-btn[data-category="manga"]');
        const animeItem = document.querySelector('.banner-preset-select-btn[data-preset-slug="naruto_valley"]');
        const mangaItem = document.querySelector('.banner-preset-select-btn[data-preset-slug="berserk_eclipse"]');

        const span = document.createElement('span');
        span.textContent = 'Nested Manga';
        mangaFilterBtn.appendChild(span);

        span.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));

        expect(mangaFilterBtn.classList.contains('btn--primary')).toBe(true);
        expect(mangaItem.classList.contains('hidden')).toBe(false);
        expect(animeItem.classList.contains('hidden')).toBe(true);
    });
});
