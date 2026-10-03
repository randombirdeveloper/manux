import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import fs from 'fs';
import path from 'path';

describe('Profile Moderation Frontend Integration', () => {
    let dom;
    let window;
    let document;

    const scriptPath = path.resolve(__dirname, '../../themes/default/assets/js/profile-moderation.js');
    const scriptContent = fs.readFileSync(scriptPath, 'utf-8');

    const setupDom = () => {
        const html = `
            <!doctype html>
            <html>
            <body>
                <div id="profile-mod-root"
                    data-user-id="42"
                    data-csrf-token="test_token_123"
                    data-warn-success="Warning issued successfully."
                    data-ban-success="User has been banned successfully."
                    data-revoke-ban-success="Ban has been revoked successfully."
                    data-revoke-warning-success="Warning has been revoked successfully."
                    data-role-changed="User role has been changed successfully."
                    data-confirm-ban="Are you sure you want to ban this user?"
                    data-confirm-warn="Are you sure you want to warn this user?"
                    data-confirm-role="Are you sure you want to change role?"
                    data-confirm-revoke="Are you sure you want to revoke?"
                    data-error="An error occurred."
                    data-loading="Loading..."
                    data-warning-points="Warning Points"
                    data-active-ban="Active Ban"
                    data-no-ban="No active ban."
                    data-warnings="Warnings"
                    data-revoke="Revoke"
                    data-pts="pts"
                    data-permanent="Permanent"
                    data-no-records="No records found."
                    data-confirm-yes="Yes"
                    data-cancel="Cancel">

                    <div class="profile-mod-dropdown">
                        <button type="button" class="profile-mod-dropdown__trigger" id="profile-mod-trigger">
                            Actions
                        </button>
                        <div class="profile-mod-dropdown__menu" id="profile-mod-menu">
                            <button type="button" class="profile-mod-dropdown__item" data-mod-action="warn">Warn</button>
                            <button type="button" class="profile-mod-dropdown__item" data-mod-action="ban">Ban</button>
                            <button type="button" class="profile-mod-dropdown__item" data-mod-action="change-role">Change Role</button>
                            <button type="button" class="profile-mod-dropdown__item" data-mod-action="info">Info</button>
                        </div>
                    </div>

                    <div class="profile-mod-overlay" id="profile-mod-overlay"></div>

                    <div class="profile-mod-modal" id="profile-mod-warn-modal">
                        <button type="button" data-mod-close>&times;</button>
                        <select id="mod-warn-reason">
                            <option value="">Select reason</option>
                        </select>
                        <textarea id="mod-warn-custom-reason"></textarea>
                        <input type="number" id="mod-warn-points" value="10">
                        <input type="number" id="mod-warn-duration" value="7">
                        <button type="button" id="mod-warn-submit">Submit</button>
                    </div>

                    <div class="profile-mod-modal" id="profile-mod-ban-modal">
                        <button type="button" data-mod-close>&times;</button>
                        <button type="button" class="profile-mod-scope-toggle__btn is-active" data-scope="site">Site</button>
                        <button type="button" class="profile-mod-scope-toggle__btn" data-scope="category">Category</button>
                        <div id="mod-ban-category-field" class="hidden">
                            <select id="mod-ban-category">
                                <option value="">Select Category</option>
                                <option value="1">General</option>
                            </select>
                        </div>
                        <input type="text" id="mod-ban-reason" value="Violation">
                        <input type="checkbox" id="mod-ban-permanent">
                        <input type="number" id="mod-ban-days" value="7">
                        <button type="button" id="mod-ban-submit">Submit</button>
                    </div>

                    <div class="profile-mod-modal" id="profile-mod-role-modal">
                        <button type="button" data-mod-close>&times;</button>
                        <select id="mod-role-select">
                            <option value="">Select role</option>
                        </select>
                        <button type="button" id="mod-role-submit">Submit</button>
                    </div>

                    <div class="profile-mod-modal" id="profile-mod-info-modal">
                        <button type="button" data-mod-close>&times;</button>
                        <div id="mod-info-body"></div>
                    </div>
                </div>
            </body>
            </html>
        `;

        const virtualConsole = new VirtualConsole();
        virtualConsole.sendTo(console, { omitJSDOMErrors: true });

        dom = new JSDOM(html, {
            url: 'https://forum.example.test/u/test-user.42',
            runScripts: 'dangerously',
            virtualConsole,
        });

        window = dom.window;
        document = window.document;
        globalThis.document = document;
        globalThis.window = window;

        window.Swal = {
            fire: vi.fn().mockResolvedValue({ isConfirmed: true }),
        };

        const scriptEl = document.createElement('script');
        scriptEl.textContent = scriptContent;
        document.body.appendChild(scriptEl);
    };

    beforeEach(() => {
        setupDom();
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('toggles dropdown menu on trigger button click', () => {
        const trigger = document.getElementById('profile-mod-trigger');
        const menu = document.getElementById('profile-mod-menu');

        expect(menu.classList.contains('is-open')).toBe(false);
        trigger.click();
        expect(menu.classList.contains('is-open')).toBe(true);
        trigger.click();
        expect(menu.classList.contains('is-open')).toBe(false);
    });

    it('opens and closes warn modal', () => {
        const warnItem = document.querySelector('[data-mod-action="warn"]');
        const warnModal = document.getElementById('profile-mod-warn-modal');
        const overlay = document.getElementById('profile-mod-overlay');

        warnItem.click();
        expect(warnModal.classList.contains('is-open')).toBe(true);
        expect(overlay.classList.contains('is-open')).toBe(true);

        const closeBtn = warnModal.querySelector('[data-mod-close]');
        closeBtn.click();
        expect(warnModal.classList.contains('is-open')).toBe(false);
        expect(overlay.classList.contains('is-open')).toBe(false);
    });

    it('submits warn action with correct payload and triggers api call', async () => {
        const mockFetch = vi.fn().mockResolvedValue({
            ok: true,
            status: 201,
            json: async () => ({ message: 'Warning issued successfully.', warning_id: 1, total_points: 10 }),
        });
        window.fetch = mockFetch;
        globalThis.fetch = mockFetch;

        const customReason = document.getElementById('mod-warn-custom-reason');
        customReason.value = 'Inappropriate behavior';

        const submitBtn = document.getElementById('mod-warn-submit');
        submitBtn.click();

        await vi.waitFor(() => {
            expect(mockFetch).toHaveBeenCalled();
        });

        const [url, options] = mockFetch.mock.calls[0];
        expect(url).toBe('/api/v1/profile/42/warn');
        expect(options.method).toBe('POST');
        const body = JSON.parse(options.body);
        expect(body.custom_reason).toBe('Inappropriate behavior');
    });

    it('handles ban modal scope toggle between site and category', () => {
        const banItem = document.querySelector('[data-mod-action="ban"]');
        banItem.click();

        const catScopeBtn = document.querySelector('.profile-mod-scope-toggle__btn[data-scope="category"]');
        const catField = document.getElementById('mod-ban-category-field');

        catScopeBtn.click();
        expect(catScopeBtn.classList.contains('is-active')).toBe(true);
        expect(catField.classList.contains('hidden')).toBe(false);
    });
});
