import { beforeEach, describe, it, expect, vi } from 'vitest';
import fs from 'fs';
import path from 'path';

describe('user-hover-card', () => {
    const rawScript = fs.readFileSync(
        path.resolve(__dirname, '../../themes/default/assets/js/user-hover-card.js'),
        'utf-8'
    );
    const cardScript = rawScript.replace(/^\s*import\s+[^;]+;/gm, '');

    const setupDom = (options = {}) => {
        const currentUserId = options.currentUserId ?? 5;
        const blockEnabled = options.blockEnabled ?? 'true';
        const dmEnabled = options.dmEnabled ?? 'true';

        document.body.innerHTML = `
            <dialog id="user-hover-card"
                    class="user-hover-card"
                    data-current-user-id="${currentUserId}"
                    data-block-enabled="${blockEnabled}"
                    data-dm-enabled="${dmEnabled}"
                    data-i18n='{"block":"Block","unblock":"Unblock","blockConfirm":"Block :username?","confirmBtn":"Yes","cancelBtn":"No","forbidden":"Access denied"}'
                    hidden>
                <div class="user-hover-card__panel">
                    <div class="user-hover-card__avatar-wrap">
                        <img class="user-hover-card__avatar" data-card-avatar hidden />
                        <div class="user-hover-card__avatar-fallback" data-card-avatar-fallback></div>
                    </div>
                    <div id="user-card-name" data-card-username></div>
                    <div data-card-role></div>
                    <div data-card-title hidden></div>
                    <div class="user-hover-card__stat"><span data-card-posts></span></div>
                    <div class="user-hover-card__stat"><span data-card-reputation></span></div>
                    <div class="user-hover-card__stat"><span data-card-joined></span></div>
                    <a href="#" data-card-profile-link></a>
                    <button type="button" data-card-dm-btn hidden></button>
                    <div data-card-block-section hidden>
                        <button type="button" data-card-block-btn>
                            <span data-card-block-label>Block</span>
                        </button>
                    </div>
                </div>
            </dialog>

            <div class="postbit">
                <div class="postbit__user">
                    <button type="button"
                            data-user-card-trigger
                            data-user-id="42"
                            data-username="TargetUser"
                            data-role="Member"
                            data-posts="10"
                            data-reputation="5"
                            data-joined="2026-01-01"
                            data-profile-url="/users/42">Trigger</button>
                </div>
            </div>
        `;
    };

    beforeEach(() => {
        delete window.__userHoverCardLoaded;
        delete window.initUserHoverCard;
        delete window.openDmChat;
        delete window.Swal;
        global.fetch = vi.fn();
    });

    it('shows block section and DM button when enabled for another member', () => {
        setupDom({ currentUserId: 5, blockEnabled: 'true', dmEnabled: 'true' });
        new Function(cardScript)();

        const trigger = document.querySelector('[data-user-card-trigger]');
        trigger.dispatchEvent(new Event('click', { bubbles: true }));

        const card = document.getElementById('user-hover-card');
        const blockSection = card.querySelector('[data-card-block-section]');
        const dmBtn = card.querySelector('[data-card-dm-btn]');

        expect(blockSection.hidden).toBe(false);
        expect(dmBtn.hidden).toBe(false);
    });

    it('hides block section when block plugin is disabled', () => {
        setupDom({ currentUserId: 5, blockEnabled: 'false', dmEnabled: 'true' });
        new Function(cardScript)();

        const trigger = document.querySelector('[data-user-card-trigger]');
        trigger.dispatchEvent(new Event('click', { bubbles: true }));

        const card = document.getElementById('user-hover-card');
        const blockSection = card.querySelector('[data-card-block-section]');
        expect(blockSection.hidden).toBe(true);
    });

    it('hides dm button and block section when viewing own card', () => {
        setupDom({ currentUserId: 42, blockEnabled: 'true', dmEnabled: 'true' });
        new Function(cardScript)();

        const trigger = document.querySelector('[data-user-card-trigger]');
        trigger.dispatchEvent(new Event('click', { bubbles: true }));

        const card = document.getElementById('user-hover-card');
        const blockSection = card.querySelector('[data-card-block-section]');
        const dmBtn = card.querySelector('[data-card-dm-btn]');

        expect(blockSection.hidden).toBe(true);
        expect(dmBtn.hidden).toBe(true);
    });

    it('calls openDmChat when function is defined on window', () => {
        setupDom({ currentUserId: 5, dmEnabled: 'true' });
        window.openDmChat = vi.fn();
        new Function(cardScript)();

        const trigger = document.querySelector('[data-user-card-trigger]');
        trigger.dispatchEvent(new Event('click', { bubbles: true }));

        const dmBtn = document.querySelector('[data-card-dm-btn]');
        dmBtn.dispatchEvent(new Event('click', { bubbles: true }));

        expect(window.openDmChat).toHaveBeenCalledWith(42, 'TargetUser');
    });

    it('falls back to location href when openDmChat is undefined', () => {
        setupDom({ currentUserId: 5, dmEnabled: 'true' });
        const originalLocation = window.location;
        delete window.location;
        let assignedHref = '';
        window.location = {
            get href() {
                return assignedHref;
            },
            set href(val) {
                assignedHref = val;
            },
            pathname: '/'
        };

        new Function(cardScript)();

        const trigger = document.querySelector('[data-user-card-trigger]');
        trigger.dispatchEvent(new Event('click', { bubbles: true }));

        const dmBtn = document.querySelector('[data-card-dm-btn]');
        dmBtn.dispatchEvent(new Event('click', { bubbles: true }));

        expect(window.location.href).toBe('/messages?to=42');
        window.location = originalLocation;
    });
});
