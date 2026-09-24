import '../../../../resources/assets/js/csp-style-registry.js';

(() => {
    if (window.__userHoverCardLoaded) {
        if (window.initUserHoverCard) {
            window.initUserHoverCard();
        }
        return;
    }
    window.__userHoverCardLoaded = true;

    let hoverTimer = null;
    let leaveTimer = null;
    let activeTrigger = null;
    let currentTargetId = null;
    const blockedUsersSet = new Set();

    const getCardI18n = () => {
        const cardEl = document.getElementById('user-hover-card');
        if (!cardEl) return {};
        try {
            return JSON.parse(cardEl.dataset.i18n || '{}');
        } catch (_) {
            return {};
        }
    };

    const initBlockedUsers = async () => {
        const cardEl = document.getElementById('user-hover-card');
        if (!cardEl) return;
        const currentUserId = parseInt(cardEl.dataset.currentUserId || '0', 10);
        if (currentUserId <= 0 || cardEl.dataset.blockEnabled !== 'true') return;

        try {
            const res = await fetch('/api/v1/user-blocks', {
                headers: { 'Accept': 'application/json' }
            });
            if (res.ok) {
                const data = await res.json();
                const ids = Array.isArray(data.data) ? data.data : (Array.isArray(data) ? data : []);
                ids.forEach(id => blockedUsersSet.add(parseInt(id, 10)));
                applyBlockedPostsState();
            }
        } catch (_) {}
    };

    const applyBlockedPostsState = () => {
        document.querySelectorAll('.postbit').forEach(postEl => {
            const trigger = postEl.querySelector('[data-user-card-trigger]');
            if (!trigger) return;
            const authorId = parseInt(trigger.dataset.userId || '0', 10);
            if (authorId > 0 && blockedUsersSet.has(authorId)) {
                postEl.classList.add('postbit--blocked-user');
                ensureBlockedBanner(postEl);
            } else {
                postEl.classList.remove('postbit--blocked-user');
                const banner = postEl.querySelector('.postbit__blocked-banner');
                if (banner) banner.remove();
            }
        });
    };

    const ensureBlockedBanner = (postEl) => {
        if (postEl.querySelector('.postbit__blocked-banner')) return;
        const i18n = getCardI18n();
        const banner = document.createElement('div');
        banner.className = 'postbit__blocked-banner';
        
        const textSpan = document.createElement('span');
        textSpan.textContent = i18n.blockedNotice || '';
        
        const toggleBtn = document.createElement('button');
        toggleBtn.type = 'button';
        toggleBtn.textContent = i18n.showContent || '';
        toggleBtn.addEventListener('click', () => {
            const bodyWrap = postEl.querySelector('.postbit__body-wrap');
            if (!bodyWrap) return;
            const isHidden = bodyWrap.classList.contains('hidden') || window.getComputedStyle(bodyWrap).display === 'none';
            bodyWrap.classList.toggle('hidden', isHidden ? false : true);
            toggleBtn.textContent = isHidden ? (i18n.hideContent || '') : (i18n.showContent || '');
        });

        banner.appendChild(textSpan);
        banner.appendChild(toggleBtn);

        const headerEl = postEl.querySelector('.postbit__header');
        if (headerEl && headerEl.nextSibling) {
            postEl.insertBefore(banner, headerEl.nextSibling);
        } else {
            postEl.appendChild(banner);
        }
    };

    const openCard = (triggerEl, moveFocus = false) => {
        const cardEl = document.getElementById('user-hover-card');
        if (!cardEl || !triggerEl?.isConnected) return;

        clearTimeout(hoverTimer);
        clearTimeout(leaveTimer);

        if (activeTrigger && activeTrigger !== triggerEl) activeTrigger.setAttribute('aria-expanded', 'false');
        activeTrigger = triggerEl;
        currentTargetId = parseInt(triggerEl.dataset.userId || '0', 10);
        const currentUserId = parseInt(cardEl.dataset.currentUserId || '0', 10);

        const username = triggerEl.dataset.username || '';
        const avatar = triggerEl.dataset.avatar || '';
        const role = triggerEl.dataset.role || '';
        const title = triggerEl.dataset.title || '';
        const posts = triggerEl.dataset.posts || '';
        const reputation = triggerEl.dataset.reputation || '';
        const joined = triggerEl.dataset.joined || '';
        const profileUrl = triggerEl.dataset.profileUrl || '#';

        const nameEl = cardEl.querySelector('[data-card-username]');
        if (nameEl) nameEl.textContent = username;

        const roleEl = cardEl.querySelector('[data-card-role]');
        if (roleEl) { roleEl.textContent = role; roleEl.hidden = !role; }

        const titleEl = cardEl.querySelector('[data-card-title]');
        if (titleEl) {
            titleEl.textContent = title;
            titleEl.hidden = !title;
        }

        cardEl.querySelector('.user-hover-card__avatar-wrap').hidden = !avatar && !triggerEl.closest('.postbit__user')?.querySelector('.postbit__avatar-wrap');
        const avatarImg = cardEl.querySelector('[data-card-avatar]');
        const avatarFallback = cardEl.querySelector('[data-card-avatar-fallback]');
        if (avatar && avatarImg) {
            avatarImg.src = avatar;
            avatarImg.alt = username;
            avatarImg.hidden = false;
            avatarImg.onerror = () => {
                avatarImg.hidden = true;
                if (avatarFallback) {
                    avatarFallback.textContent = (username ? username.substring(0, 2).toUpperCase() : 'U');
                    avatarFallback.hidden = false;
                }
            };
            if (avatarFallback) avatarFallback.hidden = true;
        } else if (avatarFallback) {
            avatarFallback.textContent = (username ? username.substring(0, 2).toUpperCase() : 'U');
            avatarFallback.hidden = false;
            if (avatarImg) avatarImg.hidden = true;
        }

        const postsEl = cardEl.querySelector('[data-card-posts]');
        if (postsEl) { postsEl.textContent = posts; postsEl.closest('.user-hover-card__stat').hidden = posts === ''; }

        const repEl = cardEl.querySelector('[data-card-reputation]');
        if (repEl) { repEl.textContent = reputation; repEl.closest('.user-hover-card__stat').hidden = reputation === ''; }

        const joinedEl = cardEl.querySelector('[data-card-joined]');
        if (joinedEl) { joinedEl.textContent = joined; joinedEl.closest('.user-hover-card__stat').hidden = joined === ''; }

        const profileLink = cardEl.querySelector('[data-card-profile-link]');
        if (profileLink) profileLink.href = profileUrl;

        const dmBtn = cardEl.querySelector('[data-card-dm-btn]');
        const blockSection = cardEl.querySelector('[data-card-block-section]');
        const blockBtn = cardEl.querySelector('[data-card-block-btn]');
        const blockLabel = cardEl.querySelector('[data-card-block-label]');

        const i18n = getCardI18n();
        const isSelf = currentUserId > 0 && currentUserId === currentTargetId;
        if (dmBtn) {
            const isDmPluginEnabled = cardEl.dataset.dmEnabled === 'true';
            dmBtn.hidden = isSelf || currentTargetId <= 0 || !isDmPluginEnabled;
        }

        if (blockSection && blockBtn && blockLabel) {
            if (isSelf || currentTargetId <= 0 || currentUserId <= 0 || cardEl.dataset.blockEnabled !== 'true') {
                blockSection.hidden = true;
            } else {
                blockSection.hidden = false;
                const isBlocked = blockedUsersSet.has(currentTargetId);
                blockLabel.textContent = isBlocked
                    ? (i18n.unblock || 'Unblock')
                    : (i18n.block || 'Block');
                blockBtn.classList.toggle('text-rose-400', !isBlocked);
                blockBtn.classList.toggle('text-muted', isBlocked);
            }
        }

        cardEl.hidden = false;
        cardEl.setAttribute('aria-hidden', 'false');
        triggerEl.setAttribute('aria-expanded', 'true');

        const previousFocus = document.activeElement;
        if (!cardEl.open) {
            if (window.innerWidth < 768 && typeof cardEl.showModal === 'function') {
                cardEl.showModal();
            } else if (typeof cardEl.show === 'function') {
                cardEl.show();
            } else {
                cardEl.setAttribute('open', '');
            }
        }
        cardEl.setAttribute('aria-modal', String(window.innerWidth < 768));
        if (window.innerWidth >= 768) positionCard(cardEl, triggerEl);
        if (moveFocus) cardEl.querySelector('button[data-user-card-close]')?.focus({ preventScroll: true });
        else if (previousFocus instanceof HTMLElement) previousFocus.focus({ preventScroll: true });
    };

    const positionCard = (cardEl, triggerEl) => {
        const rect = triggerEl.getBoundingClientRect();
        const margin = 12;
        const left = Math.max(margin, Math.min(rect.left, window.innerWidth - cardEl.offsetWidth - margin));
        const height = cardEl.offsetHeight;
        const below = rect.bottom + 8;
        const top = below + height <= window.innerHeight - margin
            ? below : Math.max(margin, Math.min(rect.top - height - 8, window.innerHeight - height - margin));
        window.CspStyleRegistry?.apply(cardEl, { left: `${Math.round(left)}px`, top: `${Math.round(top)}px` });
    };

    const closeCard = (restoreFocus = false) => {
        clearTimeout(hoverTimer);
        clearTimeout(leaveTimer);
        const cardEl = document.getElementById('user-hover-card');
        const trigger = activeTrigger;
        if (cardEl) {
            if (cardEl.open) {
                if (typeof cardEl.close === 'function') {
                    cardEl.close();
                } else {
                    cardEl.removeAttribute('open');
                }
            }
            cardEl.setAttribute('aria-hidden', 'true');
            cardEl.setAttribute('aria-modal', 'false');
            cardEl.hidden = true;
            window.CspStyleRegistry?.clear(cardEl);
        }
        activeTrigger = null;
        currentTargetId = null;
        if (trigger) {
            trigger.setAttribute('aria-expanded', 'false');
            if (restoreFocus && trigger.isConnected) trigger.focus({ preventScroll: true });
        }
    };

    const scheduleClose = () => {
        clearTimeout(hoverTimer);
        clearTimeout(leaveTimer);
        leaveTimer = setTimeout(() => {
            const card = document.getElementById('user-hover-card');
            if (!card?.contains(document.activeElement) && document.activeElement !== activeTrigger) closeCard();
        }, 180);
    };

    const redirectToLogin = () => {
        const cardEl = document.getElementById('user-hover-card');
        const loginUrl = cardEl?.dataset.loginUrl || window.__appConfig?.routes?.login || '';
        if (loginUrl) {
            window.location.href = loginUrl + '?return_to=' + encodeURIComponent(window.location.pathname);
        }
    };

    const handleDmClick = () => {
        if (!currentTargetId) return;
        const cardEl = document.getElementById('user-hover-card');
        const currentUserId = parseInt(cardEl?.dataset.currentUserId || '0', 10);

        if (currentUserId <= 0) {
            redirectToLogin();
            return;
        }

        const username = activeTrigger?.dataset.username || '';
        const recipientId = currentTargetId;
        closeCard();

        if (typeof window.openDmChat === 'function') {
            window.openDmChat(recipientId, username);
        } else {
            window.location.href = `/messages?to=${recipientId}`;
        }
    };

    const handleBlockClick = async () => {
        if (!currentTargetId) return;
        const cardEl = document.getElementById('user-hover-card');
        const currentUserId = parseInt(cardEl?.dataset.currentUserId || '0', 10);
        const i18n = getCardI18n();

        if (currentUserId <= 0) {
            redirectToLogin();
            return;
        }

        const targetId = currentTargetId;
        const username = activeTrigger?.dataset.username || '';
        const isBlocked = blockedUsersSet.has(targetId);

        if (!isBlocked) {
            if (typeof Swal !== 'undefined') {
                const confirmMsg = (i18n.blockConfirm || '').replace(':username', username);
                const result = await Swal.fire({
                    title: i18n.blockTitle || '',
                    text: confirmMsg,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d91643',
                    cancelButtonColor: '#4b5563',
                    confirmButtonText: i18n.confirmBtn || '',
                    cancelButtonText: i18n.cancelBtn || '',
                });
                if (!result.isConfirmed) return;
            }

            try {
                const res = await fetch('/api/v1/user-blocks', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({ user_id: targetId })
                });

                if (res.status === 401) {
                    redirectToLogin();
                    return;
                }

                if (res.status === 403) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            text: i18n.forbidden || '',
                            timer: 2500,
                            showConfirmButton: false,
                        });
                    }
                    return;
                }

                if (res.status === 429) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            text: i18n.rateLimited || '',
                            timer: 2500,
                            showConfirmButton: false,
                        });
                    }
                    return;
                }

                if (res.ok) {
                    blockedUsersSet.add(targetId);
                    applyBlockedPostsState();
                    closeCard();
                    if (typeof Swal !== 'undefined') {
                        const successMsg = (i18n.blockedSuccess || '').replace(':username', username);
                        Swal.fire({
                            icon: 'success',
                            text: successMsg,
                            timer: 2000,
                            showConfirmButton: false,
                        });
                    }
                }
            } catch (_) {}
        } else {
            try {
                const res = await fetch(`/api/v1/user-blocks/${targetId}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    }
                });

                if (res.status === 401) {
                    redirectToLogin();
                    return;
                }

                if (res.status === 403) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            text: i18n.forbidden || '',
                            timer: 2500,
                            showConfirmButton: false,
                        });
                    }
                    return;
                }

                if (res.ok) {
                    blockedUsersSet.delete(targetId);
                    applyBlockedPostsState();
                    closeCard();
                    if (typeof Swal !== 'undefined') {
                        const successMsg = (i18n.unblockedSuccess || ':username has been unblocked.').replace(':username', username);
                        Swal.fire({
                            icon: 'success',
                            text: successMsg,
                            timer: 2000,
                            showConfirmButton: false,
                        });
                    }
                }
            } catch (_) {}
        }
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
                if (cardEl.getAttribute('aria-hidden') === 'false' && activeTrigger === btn) {
                    closeCard();
                } else {
                    openCard(btn, true);
                }
            });
        });

        document.querySelectorAll('[data-user-card-hover]').forEach(el => {
            if (el.__userCardHoverBound) return;
            el.__userCardHoverBound = true;

            el.addEventListener('mouseenter', () => {
                if (window.innerWidth < 768 || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
                clearTimeout(leaveTimer);
                hoverTimer = setTimeout(() => {
                    const triggerBtn = el.closest('.postbit__user')?.querySelector('[data-user-card-trigger]');
                    if (triggerBtn) {
                        openCard(triggerBtn);
                    }
                }, 250);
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
        cardEl.addEventListener('focusout', scheduleClose);
        cardEl.addEventListener('mouseenter', () => {
            clearTimeout(leaveTimer);
        });
        cardEl.addEventListener('mouseleave', () => {
            if (window.innerWidth >= 768) {
                scheduleClose();
            }
        });

        cardEl.querySelectorAll('[data-user-card-close]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                closeCard(true);
            });
        });

        const dmBtn = cardEl.querySelector('[data-card-dm-btn]');
        if (dmBtn && !dmBtn.__dmBound) {
            dmBtn.__dmBound = true;
            dmBtn.addEventListener('click', handleDmClick);
        }

        const blockBtn = cardEl.querySelector('[data-card-block-btn]');
        if (blockBtn && !blockBtn.__blockBound) {
            blockBtn.__blockBound = true;
            blockBtn.addEventListener('click', handleBlockClick);
        }
    };

    document.addEventListener('click', (e) => {
        const cardEl = document.getElementById('user-hover-card');
        if (!cardEl || cardEl.getAttribute('aria-hidden') === 'true') return;
        if (!cardEl.contains(e.target) && !e.target.closest('[data-user-card-trigger]')) {
            closeCard();
        }
    });

    document.addEventListener('keydown', (e) => {
        const dialog = document.getElementById('user-hover-card');
        if (e.key === 'Tab' && dialog?.open && dialog.getAttribute('aria-modal') === 'true') {
            const targets = [...dialog.querySelectorAll('button:not(:disabled), a[href], [tabindex="0"]')].filter(el => el.getClientRects().length > 0);
            const first = targets[0];
            const last = targets[targets.length - 1];
            if (e.shiftKey && (document.activeElement === first || document.activeElement === dialog)) {
                e.preventDefault();
                last?.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first?.focus();
            }
        }
        if (e.key === 'Escape') {
            const cardEl = document.getElementById('user-hover-card');
            if (cardEl && cardEl.getAttribute('aria-hidden') === 'false') {
                const prevTrigger = activeTrigger;
                closeCard();
                if (prevTrigger && typeof prevTrigger.focus === 'function') {
                    prevTrigger.focus();
                }
            }
        }
    });

    window.addEventListener('resize', () => {
        const card = document.getElementById('user-hover-card');
        if (!activeTrigger || !card?.open) return;
        if ((window.innerWidth < 768) !== (card.getAttribute('aria-modal') === 'true')) closeCard(true);
        else if (window.innerWidth >= 768) positionCard(card, activeTrigger);
    });
    window.addEventListener('scroll', () => {
        const card = document.getElementById('user-hover-card');
        if (activeTrigger && card?.open && window.innerWidth >= 768) positionCard(card, activeTrigger);
    }, { passive: true });
    document.addEventListener('htmx:beforeCleanupElement', event => {
        if (activeTrigger && (event.detail.elt.contains(activeTrigger) || event.detail.elt.contains(document.getElementById('user-hover-card')))) closeCard();
    });

    window.initUserHoverCard = () => {
        attachListeners();
        initBlockedUsers();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', window.initUserHoverCard);
    } else {
        window.initUserHoverCard();
    }

    document.addEventListener('htmx:afterSwap', () => {
        window.initUserHoverCard();
    });
})();
