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
        const socialEnabled = options.socialEnabled ?? 'true';

        document.body.innerHTML = `
            <dialog id="user-hover-card"
                    class="user-hover-card"
                    data-current-user-id="${currentUserId}"
                    data-block-enabled="${blockEnabled}"
                    data-social-enabled="${socialEnabled}"
                    data-dm-enabled="${dmEnabled}"
                    data-relationship-url="/api/v1/social/relationship/:id"
                    data-follow-url="/api/v1/social/follow/:id"
                    data-unfollow-url="/api/v1/social/unfollow/:id"
                    data-friend-request-url="/api/v1/social/friend-request/:id"
                    data-friend-accept-url="/api/v1/social/friend-accept/:id"
                    data-friend-reject-url="/api/v1/social/friend-reject/:id"
                    data-friend-remove-url="/api/v1/social/friend-remove/:id"
                    data-block-url="/api/v1/user-blocks"
                    data-unblock-url="/api/v1/user-blocks/:id"
                    data-i18n='{"block":"Block","unblock":"Unblock","blockConfirm":"Block :username?","confirmBtn":"Yes","cancelBtn":"No","forbidden":"Access denied","follow":"Follow","unfollow":"Unfollow","addFriend":"Add Friend","friendRequestSent":"Request Sent","accept":"Accept","reject":"Reject","areFriends":"Friends","removeFriend":"Remove Friend","removeFriendConfirm":"Remove :username?","removeFriendTitle":"Remove","removeFriendBtn":"Remove","retry":"Retry","blockedNotice":"Blocked user content","showContent":"Show","hideContent":"Hide"}'
                    hidden>
                <div class="user-hover-card__backdrop" data-user-card-close></div>
                <div class="user-hover-card__panel">
                    <div class="user-hover-card__header">
                        <div class="user-hover-card__identity">
                            <div class="user-hover-card__avatar-wrap">
                                <img class="user-hover-card__avatar" data-card-avatar hidden />
                                <div class="user-hover-card__avatar-fallback" data-card-avatar-fallback></div>
                            </div>
                            <div class="user-hover-card__user-info">
                                <div id="user-card-name" data-card-username></div>
                                <a href="#" data-card-profile-link>Profile</a>
                            </div>
                        </div>
                        <button type="button" data-user-card-close></button>
                    </div>

                    <div class="user-hover-card__stats-section" data-card-stats-section hidden>
                        <div data-card-role></div>
                        <div data-card-title hidden></div>
                        <div class="user-hover-card__stat"><span data-card-posts></span></div>
                        <div class="user-hover-card__stat"><span data-card-reputation></span></div>
                        <div class="user-hover-card__stat"><span data-card-joined></span></div>
                    </div>

                    <div class="user-hover-card__actions" data-card-actions>
                        <button type="button" data-card-action="send-dm" data-card-dm-btn hidden></button>

                        <div class="user-hover-card__social-group" data-card-social-group hidden>
                            <div class="user-hover-card__social-loading" data-card-social-loading hidden></div>
                            <div class="user-hover-card__social-content" data-card-social-content>
                                <button type="button" data-card-action="toggle-follow" data-card-follow-btn hidden>
                                    <i data-card-follow-icon></i>
                                    <span data-card-follow-label></span>
                                    <span data-card-follow-spinner hidden></span>
                                </button>

                                <div data-card-friend-wrap>
                                    <button type="button" data-card-action="send-friend-request" data-card-friend-req-btn hidden>
                                        <span data-card-friend-spinner hidden></span>
                                    </button>
                                    <div data-card-friend-pending hidden></div>
                                    <div data-card-friend-incoming hidden>
                                        <button type="button" data-card-action="accept-friend-request" data-card-friend-accept-btn></button>
                                        <button type="button" data-card-action="reject-friend-request" data-card-friend-reject-btn></button>
                                    </div>
                                    <div data-card-friends-status hidden></div>
                                </div>

                                <div data-card-social-retry hidden>
                                    <button type="button" data-card-action="retry-social"></button>
                                </div>
                            </div>
                        </div>

                        <div class="user-hover-card__danger-group" data-card-danger-group hidden>
                            <button type="button" data-card-action="remove-friend" data-card-remove-friend-btn hidden></button>
                            <button type="button" data-card-action="toggle-block" data-card-block-btn hidden>
                                <i data-card-block-icon></i>
                                <span data-card-block-label></span>
                            </button>
                        </div>
                    </div>
                </div>
            </dialog>

            <div class="postbit" id="post-101">
                <div class="postbit__header">
                    <div class="postbit__header-user">
                        <div class="postbit__avatar-wrap" data-user-card-hover data-user-id="42">
                            <a href="/users/42">Avatar</a>
                        </div>
                        <a href="/users/42" class="postbit__username" data-user-card-hover data-user-id="42">TargetUser</a>
                        <button type="button"
                                class="postbit__header-trigger"
                                data-user-card-trigger
                                data-card-mode="detailed"
                                data-user-id="42"
                                data-username="TargetUser"
                                data-avatar="/avatars/42.png"
                                data-role="Admin"
                                data-title="Hero"
                                data-posts="150"
                                data-reputation="45"
                                data-joined="2025-02-10"
                                data-profile-url="/users/42">Detailed Trigger</button>
                    </div>
                </div>
                <div class="postbit__body-wrap">
                    <div class="postbit__body">Post content here</div>
                </div>
                <div class="postbit__side-panel" style="display: block;">
                    <button type="button"
                            class="postbit__side-trigger"
                            data-user-card-trigger
                            data-card-mode="compact"
                            data-user-id="42"
                            data-username="TargetUser"
                            data-avatar="/avatars/42.png"
                            data-role="Admin"
                            data-title="Hero"
                            data-posts="150"
                            data-reputation="45"
                            data-joined="2025-02-10"
                            data-profile-url="/users/42">Compact Trigger</button>
                </div>
            </div>
        `;
    };

    beforeEach(() => {
        delete window.__userHoverCardLoaded;
        delete window.initUserHoverCard;
        delete window.openDmChat;
        delete window.Swal;
        global.fetch = vi.fn().mockImplementation((url) => {
            if (url.includes('/api/v1/user-blocks')) {
                return Promise.resolve({
                    ok: true,
                    json: async () => ({ data: [] })
                });
            }
            if (url.includes('/api/v1/social/relationship/')) {
                return Promise.resolve({
                    ok: true,
                    json: async () => ({
                        data: {
                            following: false,
                            friendship_state: 'none',
                            request_id: null
                        }
                    })
                });
            }
            return Promise.resolve({
                ok: true,
                json: async () => ({ success: true })
            });
        });
    });

    it('renders in compact mode hiding stats section when triggered from side panel', async () => {
        setupDom();
        new Function(cardScript)();

        const trigger = document.querySelector('.postbit__side-trigger');
        trigger.dispatchEvent(new Event('click', { bubbles: true }));

        const card = document.getElementById('user-hover-card');
        const statsSection = card.querySelector('[data-card-stats-section]');
        const usernameEl = card.querySelector('[data-card-username]');
        const dmBtn = card.querySelector('[data-card-dm-btn]');
        const blockBtn = card.querySelector('[data-card-block-btn]');

        expect(card.hidden).toBe(false);
        expect(statsSection.hidden).toBe(true);
        expect(usernameEl.textContent).toBe('TargetUser');
        expect(dmBtn.hidden).toBe(false);
        expect(blockBtn.hidden).toBe(false);
    });

    it('renders in detailed mode showing stats section when triggered with detailed mode', async () => {
        setupDom();
        new Function(cardScript)();

        const trigger = document.querySelector('.postbit__header-trigger');
        trigger.dispatchEvent(new Event('click', { bubbles: true }));

        const card = document.getElementById('user-hover-card');
        const statsSection = card.querySelector('[data-card-stats-section]');
        const roleEl = card.querySelector('[data-card-role]');
        const postsEl = card.querySelector('[data-card-posts]');
        const repEl = card.querySelector('[data-card-reputation]');

        expect(statsSection.hidden).toBe(false);
        expect(roleEl.textContent).toBe('Admin');
        expect(postsEl.textContent).toBe('150');
        expect(repEl.textContent).toBe('45');
    });

    it('hides dm and block buttons when viewing own card', () => {
        setupDom({ currentUserId: 42 });
        new Function(cardScript)();

        const trigger = document.querySelector('.postbit__side-trigger');
        trigger.dispatchEvent(new Event('click', { bubbles: true }));

        const card = document.getElementById('user-hover-card');
        const dmBtn = card.querySelector('[data-card-dm-btn]');
        const socialGroup = card.querySelector('[data-card-social-group]');
        const dangerGroup = card.querySelector('[data-card-danger-group]');

        expect(dmBtn.hidden).toBe(true);
        expect(socialGroup.hidden).toBe(true);
        expect(dangerGroup.hidden).toBe(true);
    });

    it('handles openDmChat invocation and URL fallback', () => {
        setupDom({ currentUserId: 5, dmEnabled: 'true' });
        window.openDmChat = vi.fn();
        new Function(cardScript)();

        const trigger = document.querySelector('.postbit__side-trigger');
        trigger.dispatchEvent(new Event('click', { bubbles: true }));

        const dmBtn = document.querySelector('[data-card-dm-btn]');
        dmBtn.dispatchEvent(new Event('click', { bubbles: true }));

        expect(window.openDmChat).toHaveBeenCalledWith(42, 'TargetUser');
    });

    it('fetches relationship and renders follow and add-friend action states', async () => {
        setupDom();
        new Function(cardScript)();

        const trigger = document.querySelector('.postbit__side-trigger');
        trigger.dispatchEvent(new Event('click', { bubbles: true }));

        await new Promise(process.nextTick);

        const card = document.getElementById('user-hover-card');
        const followBtn = card.querySelector('[data-card-follow-btn]');
        const followLabel = card.querySelector('[data-card-follow-label]');
        const friendReqBtn = card.querySelector('[data-card-friend-req-btn]');

        expect(followBtn.hidden).toBe(false);
        expect(followLabel.textContent).toBe('Follow');
        expect(friendReqBtn.hidden).toBe(false);
    });

    it('executes follow toggle on button click', async () => {
        setupDom();
        new Function(cardScript)();

        const trigger = document.querySelector('.postbit__side-trigger');
        trigger.dispatchEvent(new Event('click', { bubbles: true }));

        await new Promise(process.nextTick);

        const followBtn = document.querySelector('[data-card-follow-btn]');
        followBtn.dispatchEvent(new Event('click', { bubbles: true }));

        await new Promise(process.nextTick);

        expect(global.fetch).toHaveBeenCalledWith('/api/v1/social/follow/42', expect.objectContaining({
            method: 'POST'
        }));

        const followLabel = document.querySelector('[data-card-follow-label]');
        expect(followLabel.textContent).toBe('Unfollow');
    });

    it('executes friend request on button click', async () => {
        setupDom();
        global.fetch = vi.fn().mockImplementation((url) => {
            if (url.includes('/api/v1/social/relationship/')) {
                return Promise.resolve({
                    ok: true,
                    json: async () => ({
                        data: { following: false, friendship_state: 'none', request_id: null }
                    })
                });
            }
            if (url.includes('/api/v1/social/friend-request/')) {
                return Promise.resolve({
                    ok: true,
                    json: async () => ({ success: true, data: { request_id: 888 } })
                });
            }
            return Promise.resolve({ ok: true, json: async () => ({}) });
        });

        new Function(cardScript)();

        const trigger = document.querySelector('.postbit__side-trigger');
        trigger.dispatchEvent(new Event('click', { bubbles: true }));

        await new Promise(process.nextTick);

        const friendReqBtn = document.querySelector('[data-card-friend-req-btn]');
        friendReqBtn.dispatchEvent(new Event('click', { bubbles: true }));

        await new Promise(process.nextTick);

        expect(global.fetch).toHaveBeenCalledWith('/api/v1/social/friend-request/42', expect.objectContaining({
            method: 'POST'
        }));

        const pendingNotice = document.querySelector('[data-card-friend-pending]');
        expect(pendingNotice.hidden).toBe(false);
        expect(friendReqBtn.hidden).toBe(true);
    });

    it('renders incoming friend request and handles accept', async () => {
        setupDom();
        global.fetch = vi.fn().mockImplementation((url) => {
            if (url.includes('/api/v1/social/relationship/')) {
                return Promise.resolve({
                    ok: true,
                    json: async () => ({
                        data: { following: false, friendship_state: 'incoming_pending', request_id: 999 }
                    })
                });
            }
            if (url.includes('/api/v1/social/friend-accept/')) {
                return Promise.resolve({
                    ok: true,
                    json: async () => ({ success: true })
                });
            }
            return Promise.resolve({ ok: true, json: async () => ({}) });
        });

        new Function(cardScript)();

        const trigger = document.querySelector('.postbit__side-trigger');
        trigger.dispatchEvent(new Event('click', { bubbles: true }));

        await new Promise(process.nextTick);

        const incomingWrap = document.querySelector('[data-card-friend-incoming]');
        expect(incomingWrap.hidden).toBe(false);

        const acceptBtn = document.querySelector('[data-card-friend-accept-btn]');
        acceptBtn.dispatchEvent(new Event('click', { bubbles: true }));

        await new Promise(process.nextTick);

        expect(global.fetch).toHaveBeenCalledWith('/api/v1/social/friend-accept/999', expect.objectContaining({
            method: 'POST'
        }));

        const friendsStatus = document.querySelector('[data-card-friends-status]');
        expect(friendsStatus.hidden).toBe(false);
    });

    it('renders remove friend button in danger group when friends and asks confirmation', async () => {
        setupDom();
        window.Swal = {
            fire: vi.fn().mockResolvedValue({ isConfirmed: true }),
            isVisible: vi.fn().mockReturnValue(false)
        };
        global.fetch = vi.fn().mockImplementation((url) => {
            if (url.includes('/api/v1/social/relationship/')) {
                return Promise.resolve({
                    ok: true,
                    json: async () => ({
                        data: { following: true, friendship_state: 'friends', request_id: null }
                    })
                });
            }
            if (url.includes('/api/v1/social/friend-remove/')) {
                return Promise.resolve({
                    ok: true,
                    json: async () => ({ success: true })
                });
            }
            return Promise.resolve({ ok: true, json: async () => ({}) });
        });

        new Function(cardScript)();

        const trigger = document.querySelector('.postbit__side-trigger');
        trigger.dispatchEvent(new Event('click', { bubbles: true }));

        await new Promise(process.nextTick);

        const removeBtn = document.querySelector('[data-card-remove-friend-btn]');
        expect(removeBtn.hidden).toBe(false);

        removeBtn.dispatchEvent(new Event('click', { bubbles: true }));

        await new Promise(process.nextTick);

        expect(window.Swal.fire).toHaveBeenCalled();
        expect(global.fetch).toHaveBeenCalledWith('/api/v1/social/friend-remove/42', expect.objectContaining({
            method: 'POST'
        }));
    });

    it('handles block button click with Swal confirmation', async () => {
        setupDom();
        window.Swal = {
            fire: vi.fn().mockResolvedValue({ isConfirmed: true }),
            isVisible: vi.fn().mockReturnValue(false)
        };
        global.fetch = vi.fn().mockImplementation((url) => {
            if (url.includes('/api/v1/user-blocks')) {
                return Promise.resolve({
                    ok: true,
                    json: async () => ({ data: [42] })
                });
            }
            return Promise.resolve({ ok: true, json: async () => ({}) });
        });

        new Function(cardScript)();

        const trigger = document.querySelector('.postbit__side-trigger');
        trigger.dispatchEvent(new Event('click', { bubbles: true }));

        const blockBtn = document.querySelector('[data-card-block-btn]');
        blockBtn.dispatchEvent(new Event('click', { bubbles: true }));

        await new Promise(process.nextTick);

        expect(window.Swal.fire).toHaveBeenCalled();
        expect(global.fetch).toHaveBeenCalledWith('/api/v1/user-blocks', expect.objectContaining({
            method: 'POST'
        }));
    });

    it('shows retry button on relationship fetch error and retries on click', async () => {
        setupDom();
        let failFirst = true;
        global.fetch = vi.fn().mockImplementation((url) => {
            if (url.includes('/api/v1/social/relationship/')) {
                if (failFirst) {
                    failFirst = false;
                    return Promise.reject(new Error('Network error'));
                }
                return Promise.resolve({
                    ok: true,
                    json: async () => ({
                        data: { following: false, friendship_state: 'none', request_id: null }
                    })
                });
            }
            return Promise.resolve({ ok: true, json: async () => ({}) });
        });

        new Function(cardScript)();

        const trigger = document.querySelector('.postbit__side-trigger');
        trigger.dispatchEvent(new Event('click', { bubbles: true }));

        await new Promise(process.nextTick);

        const retryWrap = document.querySelector('[data-card-social-retry]');
        expect(retryWrap.hidden).toBe(false);

        const retryBtn = retryWrap.querySelector('button');
        retryBtn.dispatchEvent(new Event('click', { bubbles: true }));

        await new Promise(process.nextTick);

        expect(retryWrap.hidden).toBe(true);
        const followBtn = document.querySelector('[data-card-follow-btn]');
        expect(followBtn.hidden).toBe(false);
    });

    it('opens card when clicking avatar element', async () => {
        setupDom();
        new Function(cardScript)();

        const avatarWrap = document.querySelector('.postbit__avatar-wrap');
        avatarWrap.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));

        const card = document.getElementById('user-hover-card');
        expect(card.hidden).toBe(false);
        expect(card.getAttribute('aria-hidden')).toBe('false');
        expect(card.querySelector('[data-card-username]').textContent).toBe('TargetUser');
    });

    it('opens card when clicking username link without modifier keys', async () => {
        setupDom();
        new Function(cardScript)();

        const usernameLink = document.querySelector('.postbit__username');
        const clickEvent = new MouseEvent('click', { bubbles: true, cancelable: true });
        usernameLink.dispatchEvent(clickEvent);

        expect(clickEvent.defaultPrevented).toBe(true);
        const card = document.getElementById('user-hover-card');
        expect(card.hidden).toBe(false);
        expect(card.getAttribute('aria-hidden')).toBe('false');
        expect(card.querySelector('[data-card-username]').textContent).toBe('TargetUser');
    });

    it('closes card when clicking close button', async () => {
        setupDom();
        new Function(cardScript)();

        const trigger = document.querySelector('.postbit__header-trigger');
        trigger.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));

        const card = document.getElementById('user-hover-card');
        expect(card.hidden).toBe(false);
        expect(card.getAttribute('aria-hidden')).toBe('false');

        const closeBtn = card.querySelector('button[data-user-card-close]');
        closeBtn.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));

        expect(card.hidden).toBe(true);
        expect(card.getAttribute('aria-hidden')).toBe('true');
    });

    it('closes card when clicking outside the dialog', async () => {
        setupDom();
        new Function(cardScript)();

        const trigger = document.querySelector('.postbit__header-trigger');
        trigger.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));

        const card = document.getElementById('user-hover-card');
        expect(card.hidden).toBe(false);
        expect(card.getAttribute('aria-hidden')).toBe('false');

        document.body.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));

        expect(card.hidden).toBe(true);
        expect(card.getAttribute('aria-hidden')).toBe('true');
    });

    it('closes card when pressing Escape key', async () => {
        setupDom();
        new Function(cardScript)();

        const trigger = document.querySelector('.postbit__header-trigger');
        trigger.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));

        const card = document.getElementById('user-hover-card');
        expect(card.hidden).toBe(false);
        expect(card.getAttribute('aria-hidden')).toBe('false');

        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));

        expect(card.hidden).toBe(true);
        expect(card.getAttribute('aria-hidden')).toBe('true');
    });
});


