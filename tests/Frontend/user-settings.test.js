import { describe, it, expect, beforeEach, vi } from 'vitest';
import fs from 'fs';
import path from 'path';

describe('user settings management interactions', () => {
    const rawScript = fs.readFileSync(
        path.resolve(__dirname, '../../themes/default/assets/js/user-settings.js'),
        'utf-8'
    );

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

                <div class="gradient-grid">
                    <button type="button" class="cover-gradient-preset-btn border-primary" data-preset-key="sunset_blaze">
                        <span class="absolute top-1 right-1"></span>
                    </button>
                    <button type="button" class="cover-gradient-preset-btn border-transparent" data-preset-key="ocean_depths"></button>
                </div>

                <form id="avatar-upload-form">
                    <input type="file" id="avatar-file-input" name="avatar" />
                    <button type="button" id="btn-remove-avatar" data-confirm="Remove avatar?" data-swal-confirm-yes="Yes" data-swal-confirm-no="No">Remove</button>
                </form>

                <img id="appearance-avatar-preview" src="" class="hidden" />
                <div id="appearance-avatar-fallback">TU</div>

                <button type="button" id="btn-resend-email-change">Resend</button>
                <button type="button" id="btn-cancel-email-change" data-confirm="Cancel?" data-swal-confirm-yes="Yes" data-swal-confirm-no="No">Cancel</button>

                <div id="pending-friends-section">
                    <div id="pending-requests-list">
                        <div class="profile-item-card" id="pending-req-88">
                            <button type="button" data-action="friend-accept" data-user-id="88">Accept</button>
                            <button type="button" data-action="friend-reject" data-user-id="88">Reject</button>
                        </div>
                    </div>
                </div>

                <div id="friends-list-container">
                    <div class="profile-item-card" id="friend-item-99">
                        <button type="button" data-action="friend-remove" data-user-id="99" data-confirm="Remove?" data-swal-confirm-yes="Yes" data-swal-confirm-no="No">Remove</button>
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

        new Function(rawScript)();
        document.dispatchEvent(new Event('DOMContentLoaded'));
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

    it('remains idempotent and prevents duplicate bindings on HTMX swaps and history restore', async () => {
        document.dispatchEvent(new CustomEvent('htmx:afterSwap', { detail: { target: document.body } }));
        document.dispatchEvent(new CustomEvent('htmx:afterSettle', { detail: { target: document.body } }));
        document.dispatchEvent(new CustomEvent('htmx:historyRestore'));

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
});
