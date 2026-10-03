import { beforeEach, afterEach, describe, it, expect, vi } from 'vitest';
import fs from 'fs';
import path from 'path';

describe('user-hover-card timing and anchor positioning', () => {
    const rawScript = fs.readFileSync(
        path.resolve(__dirname, '../../themes/default/assets/js/user-hover-card.js'),
        'utf-8'
    );
    const cardScript = rawScript.replace(/^\s*import\s+[^;]+;/gm, '');

    beforeEach(() => {
        vi.useFakeTimers();
        delete window.__userHoverCardLoaded;
        delete window.initUserHoverCard;
        global.fetch = vi.fn().mockResolvedValue({
            ok: true,
            json: async () => ({ data: [] })
        });

        Object.defineProperty(window, 'matchMedia', {
            writable: true,
            value: vi.fn().mockImplementation(query => ({
                matches: true,
                media: query,
                onchange: null,
                addListener: vi.fn(),
                removeListener: vi.fn(),
                addEventListener: vi.fn(),
                removeEventListener: vi.fn(),
                dispatchEvent: vi.fn(),
            })),
        });

        window.innerWidth = 1280;
        window.innerHeight = 800;

        document.body.innerHTML = `
            <dialog id="user-hover-card"
                    class="user-hover-card"
                    data-current-user-id="10"
                    data-block-enabled="true"
                    data-dm-enabled="true"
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
                    <button type="button" data-user-card-close></button>
                    <div data-card-block-section hidden>
                        <button type="button" data-card-block-btn>
                            <span data-card-block-label>Block</span>
                        </button>
                    </div>
                </div>
            </dialog>

            <div class="postbit" id="post-201">
                <div class="postbit__header">
                    <div class="postbit__header-user">
                        <div class="postbit__avatar-wrap" id="avatar-hover-target" data-user-card-hover data-user-id="88">
                            <a href="/users/88">Avatar</a>
                        </div>
                        <a href="/users/88" class="postbit__username" id="username-hover-target" data-user-card-hover data-user-id="88">HoverMember</a>
                        <button type="button"
                                class="postbit__member-info-btn"
                                data-user-card-trigger
                                data-user-id="88"
                                data-username="HoverMember"
                                data-avatar="/avatars/88.png"
                                data-role="VIP"
                                data-title="Legend"
                                data-posts="450"
                                data-reputation="99"
                                data-joined="2024-05-12"
                                data-profile-url="/users/88">Info</button>
                    </div>
                </div>
            </div>
        `;

        new Function(cardScript)();
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('opens card after exact 350ms hover delay', () => {
        const hoverTarget = document.querySelector('#username-hover-target');
        const card = document.getElementById('user-hover-card');

        hoverTarget.dispatchEvent(new Event('mouseenter'));

        vi.advanceTimersByTime(340);
        expect(card.hidden).toBe(true);

        vi.advanceTimersByTime(15);
        expect(card.hidden).toBe(false);
        expect(card.getAttribute('aria-hidden')).toBe('false');
        expect(card.querySelector('[data-card-username]').textContent).toBe('HoverMember');
    });

    it('cancels open if mouse leaves before 350ms', () => {
        const hoverTarget = document.querySelector('#avatar-hover-target');
        const card = document.getElementById('user-hover-card');

        hoverTarget.dispatchEvent(new Event('mouseenter'));
        vi.advanceTimersByTime(200);
        hoverTarget.dispatchEvent(new Event('mouseleave'));
        vi.advanceTimersByTime(200);

        expect(card.hidden).toBe(true);
    });

    it('closes card after 200ms when mouse leaves', () => {
        const hoverTarget = document.querySelector('#username-hover-target');
        const card = document.getElementById('user-hover-card');

        hoverTarget.dispatchEvent(new Event('mouseenter'));
        vi.advanceTimersByTime(350);
        expect(card.hidden).toBe(false);

        hoverTarget.dispatchEvent(new Event('mouseleave'));
        vi.advanceTimersByTime(190);
        expect(card.hidden).toBe(false);

        vi.advanceTimersByTime(20);
        expect(card.hidden).toBe(true);
    });

    it('keeps card open when mouse moves into card within 200ms', () => {
        const hoverTarget = document.querySelector('#username-hover-target');
        const card = document.getElementById('user-hover-card');

        hoverTarget.dispatchEvent(new Event('mouseenter'));
        vi.advanceTimersByTime(350);
        expect(card.hidden).toBe(false);

        hoverTarget.dispatchEvent(new Event('mouseleave'));
        vi.advanceTimersByTime(100);
        card.dispatchEvent(new Event('mouseenter'));
        vi.advanceTimersByTime(200);

        expect(card.hidden).toBe(false);
    });
});
