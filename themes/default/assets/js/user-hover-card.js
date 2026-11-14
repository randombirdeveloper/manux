import '../../../../resources/assets/js/csp-style-registry.js';
import { getCardI18n, redirectToLogin } from './hover-card/HoverCardDomUtils.js';
import { positionCard, handleTabTrapFocus } from './hover-card/HoverCardPositioner.js';
import { HoverCardBlockHandler } from './hover-card/HoverCardBlockHandler.js';
import { HoverCardSocialActions } from './hover-card/HoverCardSocialActions.js';

(() => {
    if (window.__userHoverCardLoaded) {
        if (window.initUserHoverCard) window.initUserHoverCard();
        return;
    }
    window.__userHoverCardLoaded = true;

    let hoverTimer = null, leaveTimer = null, activeTrigger = null, activeAnchor = null;
    let currentTargetId = null, activeFetchToken = 0;

    const blockHandler = new HoverCardBlockHandler();
    const socialActions = new HoverCardSocialActions();

    const openCard = (triggerEl, anchorEl = null, moveFocus = false) => {
        const cardEl = document.getElementById('user-hover-card');
        if (!cardEl || !triggerEl?.isConnected) return;
        clearTimeout(hoverTimer);
        clearTimeout(leaveTimer);

        const postbitEl = triggerEl.closest('.postbit') || anchorEl?.closest('.postbit');
        const fallbackTrigger = postbitEl?.querySelector('[data-user-card-trigger]');
        const sourceEl = (triggerEl.dataset?.username || triggerEl.dataset?.userId) ? triggerEl : (fallbackTrigger || triggerEl);

        if (activeTrigger && activeTrigger !== triggerEl) activeTrigger.setAttribute('aria-expanded', 'false');
        activeTrigger = triggerEl;
        activeAnchor = anchorEl && anchorEl.isConnected ? anchorEl : triggerEl;
        currentTargetId = parseInt(sourceEl.dataset?.userId || fallbackTrigger?.dataset?.userId || postbitEl?.dataset?.userId || triggerEl.dataset?.userId || '0', 10);
        if (!currentTargetId || currentTargetId <= 0) return;
        const thisUserId = currentTargetId;
        const currentUserId = parseInt(cardEl.dataset.currentUserId || '0', 10);
        const token = ++activeFetchToken;

        const username = sourceEl.dataset?.username || fallbackTrigger?.dataset?.username || postbitEl?.dataset?.username || '';
        const avatar = sourceEl.dataset?.avatar || fallbackTrigger?.dataset?.avatar || postbitEl?.dataset?.avatar || '';
        const role = sourceEl.dataset?.role || fallbackTrigger?.dataset?.role || postbitEl?.dataset?.role || '';
        const title = sourceEl.dataset?.title || fallbackTrigger?.dataset?.title || postbitEl?.dataset?.title || '';
        const posts = sourceEl.dataset?.posts || fallbackTrigger?.dataset?.posts || postbitEl?.dataset?.posts || '';
        const reputation = sourceEl.dataset?.reputation || fallbackTrigger?.dataset?.reputation || postbitEl?.dataset?.reputation || '';
        const joined = sourceEl.dataset?.joined || fallbackTrigger?.dataset?.joined || postbitEl?.dataset?.joined || '';
        const profileUrl = sourceEl.dataset?.profileUrl || fallbackTrigger?.dataset?.profileUrl || postbitEl?.dataset?.profileUrl || sourceEl.getAttribute?.('href') || sourceEl.querySelector?.('a')?.getAttribute('href') || '#';

        const nameEl = cardEl.querySelector('[data-card-username]');
        if (nameEl) nameEl.textContent = username;
        const profileLink = cardEl.querySelector('[data-card-profile-link]');
        if (profileLink) profileLink.href = profileUrl;

        const avatarWrap = cardEl.querySelector('.user-hover-card__avatar-wrap');
        if (avatarWrap) avatarWrap.hidden = false;
        const avatarImg = cardEl.querySelector('[data-card-avatar]');
        const avatarFallback = cardEl.querySelector('[data-card-avatar-fallback]');
        if (avatar && avatarImg) {
            avatarImg.src = avatar;
            avatarImg.alt = username;
            avatarImg.onload = () => {
                if (currentTargetId !== thisUserId) return;
                avatarImg.hidden = false;
                if (avatarFallback) avatarFallback.hidden = true;
            };
            avatarImg.onerror = () => {
                if (currentTargetId !== thisUserId) return;
                avatarImg.hidden = true;
                if (avatarFallback) {
                    avatarFallback.textContent = (username ? username.substring(0, 2).toUpperCase() : 'U');
                    avatarFallback.hidden = false;
                }
            };
            avatarImg.hidden = false;
            if (avatarFallback) avatarFallback.hidden = true;
        } else if (avatarFallback) {
            avatarFallback.textContent = (username ? username.substring(0, 2).toUpperCase() : 'U');
            avatarFallback.hidden = false;
            if (avatarImg) avatarImg.hidden = true;
        }

        const sidePanel = postbitEl?.querySelector('.postbit__side-panel');
        const isSidePanelVisible = sidePanel && window.getComputedStyle(sidePanel).display !== 'none';
        const triggerMode = triggerEl.dataset?.cardMode || '';
        const isCompact = triggerMode === 'compact' || (triggerMode === '' && isSidePanelVisible);

        const statsSection = cardEl.querySelector('[data-card-stats-section]');
        if (statsSection) {
            statsSection.hidden = isCompact;
            if (!isCompact) {
                const roleEl = cardEl.querySelector('[data-card-role]');
                if (roleEl) { roleEl.textContent = role; roleEl.hidden = !role; }
                const titleEl = cardEl.querySelector('[data-card-title]');
                if (titleEl) { titleEl.textContent = title; titleEl.hidden = !title; }
                const postsEl = cardEl.querySelector('[data-card-posts]');
                if (postsEl) { postsEl.textContent = posts; postsEl.closest('.user-hover-card__stat').hidden = posts === ''; }
                const repEl = cardEl.querySelector('[data-card-reputation]');
                if (repEl) { repEl.textContent = reputation; repEl.closest('.user-hover-card__stat').hidden = reputation === ''; }
                const joinedEl = cardEl.querySelector('[data-card-joined]');
                if (joinedEl) { joinedEl.textContent = joined; joinedEl.closest('.user-hover-card__stat').hidden = joined === ''; }
            }
        }

        const isSelf = currentUserId > 0 && currentUserId === currentTargetId;
        const isGuest = currentUserId <= 0;
        const dmBtn = cardEl.querySelector('[data-card-dm-btn]');
        if (dmBtn) dmBtn.hidden = isSelf || currentTargetId <= 0 || cardEl.dataset.dmEnabled !== 'true';

        const socialGroup = cardEl.querySelector('[data-card-social-group]');
        if (socialGroup) socialGroup.hidden = isSelf || isGuest || cardEl.dataset.socialEnabled !== 'true' || currentTargetId <= 0;

        const blockBtn = cardEl.querySelector('[data-card-block-btn]');
        const blockLabel = cardEl.querySelector('[data-card-block-label]');
        const blockIcon = cardEl.querySelector('[data-card-block-icon]');
        const i18n = getCardI18n();

        if (blockBtn && blockLabel) {
            if (isSelf || isGuest || cardEl.dataset.blockEnabled !== 'true' || currentTargetId <= 0) {
                blockBtn.hidden = true;
            } else {
                blockBtn.hidden = false;
                const isBlocked = blockHandler.isBlocked(currentTargetId);
                blockLabel.textContent = isBlocked ? (i18n.unblock || 'Unblock') : (i18n.block || 'Block');
                if (blockIcon) blockIcon.className = isBlocked ? 'fa-solid fa-unlock' : 'fa-solid fa-ban';
            }
        }

        const removeFriendBtn = cardEl.querySelector('[data-card-remove-friend-btn]');
        if (removeFriendBtn) removeFriendBtn.hidden = true;
        socialActions.updateDangerGroupVisibility();

        if (!isSelf && !isGuest && cardEl.dataset.socialEnabled === 'true' && currentTargetId > 0) {
            const cached = socialActions.getCachedRelationship(thisUserId);
            if (cached) {
                socialActions.renderSocialState(thisUserId, cached, currentTargetId);
            } else {
                socialActions.showSocialLoading();
                socialActions.fetchRelationship(thisUserId).then(relData => {
                    if (token === activeFetchToken && currentTargetId === thisUserId) socialActions.renderSocialState(thisUserId, relData, currentTargetId);
                }).catch(() => {
                    if (token === activeFetchToken && currentTargetId === thisUserId) socialActions.showSocialError();
                });
            }
        }

        cardEl.hidden = false;
        cardEl.removeAttribute('hidden');
        cardEl.setAttribute('aria-hidden', 'false');
        triggerEl.setAttribute('aria-expanded', 'true');

        const previousFocus = document.activeElement;
        if (!cardEl.open) {
            if (window.innerWidth < 768 && typeof cardEl.showModal === 'function') cardEl.showModal();
            else if (typeof cardEl.show === 'function') cardEl.show();
            else cardEl.setAttribute('open', '');
        }
        cardEl.setAttribute('aria-modal', String(window.innerWidth < 768));
        if (window.innerWidth >= 768) positionCard(cardEl, activeAnchor);
        if (moveFocus) cardEl.querySelector('button[data-user-card-close]')?.focus({ preventScroll: true });
        else if (previousFocus instanceof HTMLElement) previousFocus.focus({ preventScroll: true });
    };

    const closeCard = (restoreFocus = false) => {
        clearTimeout(hoverTimer);
        clearTimeout(leaveTimer);
        const cardEl = document.getElementById('user-hover-card'), trigger = activeTrigger, anchor = activeAnchor;
        if (cardEl) {
            if (cardEl.open) {
                if (typeof cardEl.close === 'function') cardEl.close();
                else cardEl.removeAttribute('open');
            }
            cardEl.setAttribute('aria-hidden', 'true');
            cardEl.setAttribute('aria-modal', 'false');
            cardEl.setAttribute('hidden', '');
            cardEl.hidden = true;
            cardEl.style.left = '';
            cardEl.style.top = '';
            window.CspStyleRegistry?.clear(cardEl);
        }
        activeTrigger = null;
        activeAnchor = null;
        currentTargetId = null;
        socialActions.currentRequestId = null;
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
        if (restoreFocus) {
            const focusTarget = anchor && anchor.isConnected ? anchor : (trigger && trigger.isConnected ? trigger : null);
            if (focusTarget && typeof focusTarget.focus === 'function') focusTarget.focus({ preventScroll: true });
        }
    };

    const scheduleClose = () => {
        clearTimeout(hoverTimer);
        clearTimeout(leaveTimer);
        leaveTimer = setTimeout(() => {
            const card = document.getElementById('user-hover-card');
            if (!card?.contains(document.activeElement) && document.activeElement !== activeTrigger && document.activeElement !== activeAnchor) closeCard();
        }, 200);
    };

    const handleDmClick = () => {
        if (!currentTargetId) return;
        const cardEl = document.getElementById('user-hover-card');
        if (parseInt(cardEl?.dataset.currentUserId || '0', 10) <= 0) { redirectToLogin(); return; }
        const username = cardEl?.querySelector('[data-card-username]')?.textContent || activeTrigger?.dataset?.username || activeTrigger?.closest?.('.postbit')?.dataset?.username || '', recipientId = currentTargetId;
        closeCard();
        if (typeof window.openDmChat === 'function') window.openDmChat(recipientId, username);
        else {
            const base = cardEl?.dataset.messagesUrl || window.__appConfig?.routes?.messages || '';
            window.location.href = `${base}${base.includes('?') ? '&' : '?'}to=${recipientId}`;
        }
    };

    const handleRetrySocial = () => {
        if (!currentTargetId) return;
        const thisUserId = currentTargetId;
        socialActions.showSocialLoading();
        socialActions.fetchRelationship(thisUserId).then(relData => {
            if (currentTargetId === thisUserId) socialActions.renderSocialState(thisUserId, relData, currentTargetId);
        }).catch(() => {
            if (currentTargetId === thisUserId) socialActions.showSocialError();
        });
    };

    const attachListeners = () => {
        const cardEl = document.getElementById('user-hover-card');
        if (!cardEl) return;

        document.querySelectorAll('[data-user-card-trigger]').forEach(btn => {
            if (btn.__userCardBound) return;
            btn.__userCardBound = true;
            btn.hidden = false;
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (cardEl.getAttribute('aria-hidden') === 'false' && activeTrigger === btn) closeCard();
                else openCard(btn, btn, true);
            });
        });

        document.querySelectorAll('[data-user-card-hover]').forEach(el => {
            if (el.__userCardHoverBound) return;
            el.__userCardHoverBound = true;
            el.addEventListener('click', (e) => {
                if (e.ctrlKey || e.metaKey || e.button === 1) return;
                e.preventDefault();
                e.stopPropagation();
                const postbitEl = el.closest('.postbit');
                const isSide = postbitEl?.querySelector('.postbit__side-panel') && window.getComputedStyle(postbitEl.querySelector('.postbit__side-panel')).display !== 'none';
                const triggerBtn = isSide ? (postbitEl?.querySelector('.postbit__member-info-btn--side') || postbitEl?.querySelector('[data-user-card-trigger]')) : (postbitEl?.querySelector('.postbit__member-info-btn--header') || postbitEl?.querySelector('[data-user-card-trigger]') || el);
                if (cardEl.getAttribute('aria-hidden') === 'false' && (activeTrigger === triggerBtn || activeAnchor === el)) closeCard();
                else openCard(triggerBtn || el, el, true);
            });
            el.addEventListener('mouseenter', () => {
                if (window.innerWidth < 768 || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
                clearTimeout(leaveTimer);
                hoverTimer = setTimeout(() => {
                    const postbitEl = el.closest('.postbit');
                    const isSide = postbitEl?.querySelector('.postbit__side-panel') && window.getComputedStyle(postbitEl.querySelector('.postbit__side-panel')).display !== 'none';
                    const triggerBtn = isSide ? (postbitEl?.querySelector('.postbit__member-info-btn--side') || postbitEl?.querySelector('[data-user-card-trigger]')) : (postbitEl?.querySelector('.postbit__member-info-btn--header') || postbitEl?.querySelector('[data-user-card-trigger]') || el);
                    if (triggerBtn) openCard(triggerBtn, el, false);
                }, 350);
            });
            el.addEventListener('mouseleave', () => {
                if (window.innerWidth < 768 || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
                clearTimeout(hoverTimer);
                scheduleClose();
            });
        });

        if (cardEl.__cardBound) return;
        cardEl.__cardBound = true;
        cardEl.addEventListener('cancel', event => { event.preventDefault(); closeCard(true); });
        cardEl.addEventListener('focusout', () => { if (typeof Swal === 'undefined' || !Swal.isVisible()) scheduleClose(); });
        cardEl.addEventListener('mouseenter', () => clearTimeout(leaveTimer));
        cardEl.addEventListener('mouseleave', () => { if (window.innerWidth >= 768) scheduleClose(); });
        cardEl.querySelectorAll('[data-user-card-close]').forEach(btn => btn.addEventListener('click', (e) => { e.stopPropagation(); closeCard(true); }));

        const bindBtn = (sel, flag, handler) => {
            const btn = cardEl.querySelector(sel);
            if (btn && !btn[flag]) { btn[flag] = true; btn.addEventListener('click', handler); }
        };
        bindBtn('[data-card-dm-btn]', '__dmBound', handleDmClick);
        bindBtn('[data-card-follow-btn]', '__followBound', () => socialActions.handleFollowClick(currentTargetId, currentTargetId));
        bindBtn('[data-card-friend-req-btn]', '__friendReqBound', () => socialActions.handleFriendReqClick(currentTargetId, currentTargetId));
        bindBtn('[data-card-friend-accept-btn]', '__acceptBound', () => socialActions.handleFriendResponse(true, currentTargetId, currentTargetId));
        bindBtn('[data-card-friend-reject-btn]', '__rejectBound', () => socialActions.handleFriendResponse(false, currentTargetId, currentTargetId));
        bindBtn('[data-card-remove-friend-btn]', '__removeBound', () => socialActions.handleRemoveFriendClick(currentTargetId, currentTargetId, activeTrigger));
        bindBtn('[data-card-block-btn]', '__blockBound', () => blockHandler.handleBlockClick(currentTargetId, activeTrigger, closeCard));
        bindBtn('[data-card-action="retry-social"]', '__retryBound', handleRetrySocial);
    };

    document.addEventListener('click', (e) => {
        const closeBtn = e.target.closest('[data-user-card-close]');
        if (closeBtn) { e.preventDefault(); e.stopPropagation(); closeCard(true); return; }

        const triggerBtn = e.target.closest('[data-user-card-trigger]');
        if (triggerBtn) {
            e.preventDefault();
            e.stopPropagation();
            const cardEl = document.getElementById('user-hover-card');
            if (cardEl && cardEl.getAttribute('aria-hidden') === 'false' && activeTrigger === triggerBtn) closeCard();
            else openCard(triggerBtn, triggerBtn, true);
            return;
        }

        const hoverEl = e.target.closest('[data-user-card-hover]');
        if (hoverEl) {
            if (e.ctrlKey || e.metaKey || e.button === 1) return;
            e.preventDefault();
            e.stopPropagation();
            const cardEl = document.getElementById('user-hover-card');
            const postbitEl = hoverEl.closest('.postbit');
            const isSide = postbitEl?.querySelector('.postbit__side-panel') && window.getComputedStyle(postbitEl.querySelector('.postbit__side-panel')).display !== 'none';
            const triggerBtn = isSide ? (postbitEl?.querySelector('.postbit__member-info-btn--side') || postbitEl?.querySelector('[data-user-card-trigger]')) : (postbitEl?.querySelector('.postbit__member-info-btn--header') || postbitEl?.querySelector('[data-user-card-trigger]') || hoverEl);
            if (cardEl && cardEl.getAttribute('aria-hidden') === 'false' && (activeTrigger === triggerBtn || activeAnchor === hoverEl)) closeCard();
            else openCard(triggerBtn || hoverEl, hoverEl, true);
            return;
        }

        const cardEl = document.getElementById('user-hover-card');
        if (!cardEl || cardEl.getAttribute('aria-hidden') === 'true') return;
        if (!cardEl.contains(e.target)) closeCard();
    });

    document.addEventListener('keydown', (e) => {
        const dialog = document.getElementById('user-hover-card');
        handleTabTrapFocus(e, dialog);
        if (e.key === 'Escape') {
            const cardEl = document.getElementById('user-hover-card');
            if (cardEl && cardEl.getAttribute('aria-hidden') === 'false') closeCard(true);
        }
    });

    window.addEventListener('resize', () => {
        const card = document.getElementById('user-hover-card');
        if (!activeTrigger || !card?.open) return;
        if ((window.innerWidth < 768) !== (card.getAttribute('aria-modal') === 'true')) closeCard(true);
        else if (window.innerWidth >= 768) positionCard(card, activeAnchor || activeTrigger);
    });
    window.addEventListener('scroll', () => {
        const card = document.getElementById('user-hover-card');
        if (activeTrigger && card?.open && window.innerWidth >= 768) positionCard(card, activeAnchor || activeTrigger);
    }, { passive: true });
    document.addEventListener('htmx:before:cleanup', event => {
        if (activeTrigger && ((event.detail?.ctx?.sourceElement ?? event.target).contains(activeTrigger) || (event.detail?.ctx?.sourceElement ?? event.target).contains(document.getElementById('user-hover-card')))) closeCard();
    });

    window.initUserHoverCard = () => {
        socialActions.clearCache();
        attachListeners();
        blockHandler.initBlockedUsers();
    };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', window.initUserHoverCard);
    else window.initUserHoverCard();

    document.addEventListener('htmx:after:swap', () => window.initUserHoverCard());
})();
