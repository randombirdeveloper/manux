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
    let activeAnchor = null;
    let currentTargetId = null;
    let currentRequestId = null;
    let activeFetchToken = 0;
    const blockedUsersSet = new Set();
    const relationshipCache = new Map();
    const pendingRelationshipRequests = new Map();

    const getCardI18n = () => {
        const cardEl = document.getElementById('user-hover-card');
        if (!cardEl) return {};
        try {
            return JSON.parse(cardEl.dataset.i18n || '{}');
        } catch (_) {
            return {};
        }
    };

    const getCsrfToken = () => {
        return document.querySelector('meta[name="csrf-token"]')?.content || '';
    };

    const resolveUrl = (templateUrl, id) => {
        return templateUrl.replace(':id', String(id));
    };

    const initBlockedUsers = async () => {
        const cardEl = document.getElementById('user-hover-card');
        if (!cardEl) return;
        const currentUserId = parseInt(cardEl.dataset.currentUserId || '0', 10);
        if (currentUserId <= 0 || cardEl.dataset.blockEnabled !== 'true') return;

        try {
            const blockUrl = cardEl.dataset.blockUrl || '/api/v1/user-blocks';
            const res = await fetch(blockUrl, {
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
            bodyWrap.classList.toggle('postbit__body-wrap--revealed', isHidden ? true : false);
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

    const fetchRelationship = async (targetId) => {
        const cardEl = document.getElementById('user-hover-card');
        if (!cardEl) return null;
        const currentUserId = parseInt(cardEl.dataset.currentUserId || '0', 10);
        if (currentUserId <= 0 || cardEl.dataset.socialEnabled !== 'true' || currentUserId === targetId) {
            return null;
        }

        const now = Date.now();
        const cached = relationshipCache.get(targetId);
        if (cached && (now - cached.timestamp < 30000)) {
            return cached.data;
        }

        if (pendingRelationshipRequests.has(targetId)) {
            return pendingRelationshipRequests.get(targetId);
        }

        const rawUrl = cardEl.dataset.relationshipUrl || '/api/v1/social/relationship/:id';
        const url = resolveUrl(rawUrl, targetId);

        const requestPromise = (async () => {
            try {
                const res = await fetch(url, {
                    headers: { 'Accept': 'application/json' }
                });
                if (res.ok) {
                    const json = await res.json();
                    const data = json.data ?? json;
                    relationshipCache.set(targetId, { data, timestamp: Date.now() });
                    return data;
                }
                throw new Error('Relationship fetch failed');
            } finally {
                pendingRelationshipRequests.delete(targetId);
            }
        })();

        pendingRelationshipRequests.set(targetId, requestPromise);
        return requestPromise;
    };

    const renderSocialState = (targetId, relData) => {
        const cardEl = document.getElementById('user-hover-card');
        if (!cardEl || currentTargetId !== targetId) return;

        const i18n = getCardI18n();
        const socialContent = cardEl.querySelector('[data-card-social-content]');
        const socialLoading = cardEl.querySelector('[data-card-social-loading]');
        const socialRetry = cardEl.querySelector('[data-card-social-retry]');
        const followBtn = cardEl.querySelector('[data-card-follow-btn]');
        const followLabel = cardEl.querySelector('[data-card-follow-label]');
        const followIcon = cardEl.querySelector('[data-card-follow-icon]');
        const followSpinner = cardEl.querySelector('[data-card-follow-spinner]');
        const friendReqBtn = cardEl.querySelector('[data-card-friend-req-btn]');
        const friendPending = cardEl.querySelector('[data-card-friend-pending]');
        const friendIncoming = cardEl.querySelector('[data-card-friend-incoming]');
        const friendsStatus = cardEl.querySelector('[data-card-friends-status]');
        const removeFriendBtn = cardEl.querySelector('[data-card-remove-friend-btn]');

        if (socialLoading) socialLoading.hidden = true;
        if (socialRetry) socialRetry.hidden = true;
        if (socialContent) socialContent.hidden = false;

        if (!relData || relData.friendship_state === 'unavailable') {
            if (followBtn) followBtn.hidden = true;
            if (friendReqBtn) friendReqBtn.hidden = true;
            if (friendPending) friendPending.hidden = true;
            if (friendIncoming) friendIncoming.hidden = true;
            if (friendsStatus) friendsStatus.hidden = true;
            if (removeFriendBtn) removeFriendBtn.hidden = true;
            updateDangerGroupVisibility();
            return;
        }

        const isFollowing = Boolean(relData.following);
        if (followBtn && followLabel && followIcon) {
            followBtn.hidden = false;
            followBtn.disabled = false;
            if (followSpinner) followSpinner.hidden = true;
            followLabel.textContent = isFollowing
                ? (i18n.unfollow || 'Unfollow')
                : (i18n.follow || 'Follow');
            followIcon.className = isFollowing ? 'fa-solid fa-user-minus' : 'fa-solid fa-user-plus';
            followBtn.dataset.following = isFollowing ? 'true' : 'false';
        }

        const friendshipState = relData.friendship_state || 'none';
        currentRequestId = relData.request_id ? parseInt(relData.request_id, 10) : null;

        if (friendReqBtn) {
            friendReqBtn.hidden = friendshipState !== 'none';
            friendReqBtn.disabled = false;
            const friendSpinner = friendReqBtn.querySelector('[data-card-friend-spinner]');
            if (friendSpinner) friendSpinner.hidden = true;
        }

        if (friendPending) {
            friendPending.hidden = friendshipState !== 'outgoing_pending';
        }

        if (friendIncoming) {
            friendIncoming.hidden = friendshipState !== 'incoming_pending';
            const acceptBtn = cardEl.querySelector('[data-card-friend-accept-btn]');
            const rejectBtn = cardEl.querySelector('[data-card-friend-reject-btn]');
            if (acceptBtn) {
                acceptBtn.disabled = false;
                acceptBtn.dataset.requestId = String(currentRequestId || '');
            }
            if (rejectBtn) {
                rejectBtn.disabled = false;
                rejectBtn.dataset.requestId = String(currentRequestId || '');
            }
        }

        if (friendsStatus) {
            friendsStatus.hidden = friendshipState !== 'friends';
        }

        if (removeFriendBtn) {
            removeFriendBtn.hidden = friendshipState !== 'friends';
            removeFriendBtn.disabled = false;
        }

        updateDangerGroupVisibility();
    };

    const updateDangerGroupVisibility = () => {
        const cardEl = document.getElementById('user-hover-card');
        if (!cardEl) return;
        const dangerGroup = cardEl.querySelector('[data-card-danger-group]');
        const removeFriendBtn = cardEl.querySelector('[data-card-remove-friend-btn]');
        const blockBtn = cardEl.querySelector('[data-card-block-btn]');

        if (!dangerGroup) return;

        const hasRemove = removeFriendBtn && !removeFriendBtn.hidden;
        const hasBlock = blockBtn && !blockBtn.hidden;

        dangerGroup.hidden = !hasRemove && !hasBlock;
    };

    const showSocialLoading = () => {
        const cardEl = document.getElementById('user-hover-card');
        if (!cardEl) return;
        const socialGroup = cardEl.querySelector('[data-card-social-group]');
        const socialLoading = cardEl.querySelector('[data-card-social-loading]');
        const socialContent = cardEl.querySelector('[data-card-social-content]');
        const socialRetry = cardEl.querySelector('[data-card-social-retry]');

        if (socialGroup) socialGroup.hidden = false;
        if (socialLoading) socialLoading.hidden = false;
        if (socialContent) socialContent.hidden = true;
        if (socialRetry) socialRetry.hidden = true;
    };

    const showSocialError = () => {
        const cardEl = document.getElementById('user-hover-card');
        if (!cardEl) return;
        const socialLoading = cardEl.querySelector('[data-card-social-loading]');
        const socialContent = cardEl.querySelector('[data-card-social-content]');
        const socialRetry = cardEl.querySelector('[data-card-social-retry]');

        if (socialLoading) socialLoading.hidden = true;
        if (socialContent) socialContent.hidden = true;
        if (socialRetry) socialRetry.hidden = false;
    };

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
        currentTargetId = parseInt(sourceEl.dataset?.userId || fallbackTrigger?.dataset?.userId || triggerEl.dataset?.userId || '0', 10);
        const thisUserId = currentTargetId;
        const currentUserId = parseInt(cardEl.dataset.currentUserId || '0', 10);
        const token = ++activeFetchToken;

        const username = sourceEl.dataset?.username || fallbackTrigger?.dataset?.username || '';
        const avatar = sourceEl.dataset?.avatar || fallbackTrigger?.dataset?.avatar || '';
        const role = sourceEl.dataset?.role || fallbackTrigger?.dataset?.role || '';
        const title = sourceEl.dataset?.title || fallbackTrigger?.dataset?.title || '';
        const posts = sourceEl.dataset?.posts || fallbackTrigger?.dataset?.posts || '';
        const reputation = sourceEl.dataset?.reputation || fallbackTrigger?.dataset?.reputation || '';
        const joined = sourceEl.dataset?.joined || fallbackTrigger?.dataset?.joined || '';
        const profileUrl = sourceEl.dataset?.profileUrl || fallbackTrigger?.dataset?.profileUrl || sourceEl.getAttribute?.('href') || sourceEl.querySelector?.('a')?.getAttribute('href') || '#';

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
        const isDmPluginEnabled = cardEl.dataset.dmEnabled === 'true';
        const isSocialPluginEnabled = cardEl.dataset.socialEnabled === 'true';
        const isBlockPluginEnabled = cardEl.dataset.blockEnabled === 'true';

        const dmBtn = cardEl.querySelector('[data-card-dm-btn]');
        if (dmBtn) {
            dmBtn.hidden = isSelf || currentTargetId <= 0 || !isDmPluginEnabled;
        }

        const socialGroup = cardEl.querySelector('[data-card-social-group]');
        if (socialGroup) {
            socialGroup.hidden = isSelf || isGuest || !isSocialPluginEnabled || currentTargetId <= 0;
        }

        const blockBtn = cardEl.querySelector('[data-card-block-btn]');
        const blockLabel = cardEl.querySelector('[data-card-block-label]');
        const blockIcon = cardEl.querySelector('[data-card-block-icon]');
        const i18n = getCardI18n();

        if (blockBtn && blockLabel) {
            if (isSelf || isGuest || !isBlockPluginEnabled || currentTargetId <= 0) {
                blockBtn.hidden = true;
            } else {
                blockBtn.hidden = false;
                const isBlocked = blockedUsersSet.has(currentTargetId);
                blockLabel.textContent = isBlocked ? (i18n.unblock || 'Unblock') : (i18n.block || 'Block');
                if (blockIcon) {
                    blockIcon.className = isBlocked ? 'fa-solid fa-unlock' : 'fa-solid fa-ban';
                }
            }
        }

        const removeFriendBtn = cardEl.querySelector('[data-card-remove-friend-btn]');
        if (removeFriendBtn) {
            removeFriendBtn.hidden = true;
        }

        updateDangerGroupVisibility();

        if (!isSelf && !isGuest && isSocialPluginEnabled && currentTargetId > 0) {
            const cached = relationshipCache.get(thisUserId);
            if (cached && (Date.now() - cached.timestamp < 30000)) {
                renderSocialState(thisUserId, cached.data);
            } else {
                showSocialLoading();
                fetchRelationship(thisUserId).then(relData => {
                    if (token === activeFetchToken && currentTargetId === thisUserId) {
                        renderSocialState(thisUserId, relData);
                    }
                }).catch(() => {
                    if (token === activeFetchToken && currentTargetId === thisUserId) {
                        showSocialError();
                    }
                });
            }
        }

        cardEl.hidden = false;
        cardEl.removeAttribute('hidden');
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
        if (window.innerWidth >= 768) positionCard(cardEl, activeAnchor);
        if (moveFocus) cardEl.querySelector('button[data-user-card-close]')?.focus({ preventScroll: true });
        else if (previousFocus instanceof HTMLElement) previousFocus.focus({ preventScroll: true });
    };

    const positionCard = (cardEl, anchorEl) => {
        if (!cardEl || !anchorEl) return;
        const rect = anchorEl.getBoundingClientRect();
        const margin = 12;
        const cardWidth = cardEl.offsetWidth || 320;
        const cardHeight = cardEl.offsetHeight || 300;
        const left = Math.max(margin, Math.min(rect.left, window.innerWidth - cardWidth - margin));
        const below = rect.bottom + 8;
        const top = below + cardHeight <= window.innerHeight - margin
            ? below : Math.max(margin, Math.min(rect.top - cardHeight - 8, window.innerHeight - cardHeight - margin));
        const leftPx = `${Math.round(left)}px`;
        const topPx = `${Math.round(top)}px`;
        cardEl.style.left = leftPx;
        cardEl.style.top = topPx;
        window.CspStyleRegistry?.apply(cardEl, { left: leftPx, top: topPx });
    };

    const closeCard = (restoreFocus = false) => {
        clearTimeout(hoverTimer);
        clearTimeout(leaveTimer);
        const cardEl = document.getElementById('user-hover-card');
        const trigger = activeTrigger;
        const anchor = activeAnchor;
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
            cardEl.setAttribute('hidden', '');
            cardEl.hidden = true;
            cardEl.style.left = '';
            cardEl.style.top = '';
            window.CspStyleRegistry?.clear(cardEl);
        }
        activeTrigger = null;
        activeAnchor = null;
        currentTargetId = null;
        currentRequestId = null;
        if (trigger) {
            trigger.setAttribute('aria-expanded', 'false');
        }
        if (restoreFocus) {
            const focusTarget = anchor && anchor.isConnected ? anchor : (trigger && trigger.isConnected ? trigger : null);
            if (focusTarget && typeof focusTarget.focus === 'function') {
                focusTarget.focus({ preventScroll: true });
            }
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

    const redirectToLogin = () => {
        const cardEl = document.getElementById('user-hover-card');
        const loginUrl = cardEl?.dataset.loginUrl || window.__appConfig?.routes?.login || '/login';
        if (loginUrl) {
            window.location.href = loginUrl + (loginUrl.includes('?') ? '&' : '?') + 'return_to=' + encodeURIComponent(window.location.pathname);
        }
    };

    const showSwalNotice = (icon, text, timer = 2200) => {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon,
                text,
                timer,
                showConfirmButton: false,
            });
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
            const messagesBase = cardEl?.dataset.messagesUrl || window.__appConfig?.routes?.messages || '/messages';
            const sep = messagesBase.includes('?') ? '&' : '?';
            window.location.href = `${messagesBase}${sep}to=${recipientId}`;
        }
    };

    const handleFollowClick = async () => {
        const targetId = currentTargetId;
        if (!targetId) return;
        const cardEl = document.getElementById('user-hover-card');
        const currentUserId = parseInt(cardEl?.dataset.currentUserId || '0', 10);
        if (currentUserId <= 0) {
            redirectToLogin();
            return;
        }

        const followBtn = cardEl.querySelector('[data-card-follow-btn]');
        const followSpinner = cardEl.querySelector('[data-card-follow-spinner]');
        const isFollowing = followBtn?.dataset.following === 'true';

        if (followBtn) followBtn.disabled = true;
        if (followSpinner) followSpinner.hidden = false;

        const rawUrl = isFollowing
            ? (cardEl.dataset.unfollowUrl || '/api/v1/social/unfollow/:id')
            : (cardEl.dataset.followUrl || '/api/v1/social/follow/:id');
        const url = resolveUrl(rawUrl, targetId);

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });

            if (res.status === 401) {
                redirectToLogin();
                return;
            }

            if (!res.ok) {
                const i18n = getCardI18n();
                showSwalNotice('error', i18n.operationFailed || 'Operation failed.');
                return;
            }

            const cached = relationshipCache.get(targetId);
            const nextFollowing = !isFollowing;
            if (cached) {
                cached.data.following = nextFollowing;
                relationshipCache.set(targetId, { data: cached.data, timestamp: Date.now() });
            } else {
                relationshipCache.set(targetId, { data: { following: nextFollowing, friendship_state: 'none', request_id: null }, timestamp: Date.now() });
            }

            if (currentTargetId === targetId) {
                const currentRel = relationshipCache.get(targetId)?.data;
                renderSocialState(targetId, currentRel);
            }
        } catch (_) {
            const i18n = getCardI18n();
            showSwalNotice('error', i18n.operationFailed || 'Operation failed.');
        } finally {
            if (followBtn) followBtn.disabled = false;
            if (followSpinner) followSpinner.hidden = true;
        }
    };

    const handleFriendReqClick = async () => {
        const targetId = currentTargetId;
        if (!targetId) return;
        const cardEl = document.getElementById('user-hover-card');
        const currentUserId = parseInt(cardEl?.dataset.currentUserId || '0', 10);
        if (currentUserId <= 0) {
            redirectToLogin();
            return;
        }

        const friendReqBtn = cardEl.querySelector('[data-card-friend-req-btn]');
        const friendSpinner = cardEl.querySelector('[data-card-friend-spinner]');
        if (friendReqBtn) friendReqBtn.disabled = true;
        if (friendSpinner) friendSpinner.hidden = false;

        const rawUrl = cardEl.dataset.friendRequestUrl || '/api/v1/social/friend-request/:id';
        const url = resolveUrl(rawUrl, targetId);

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });

            if (res.status === 401) {
                redirectToLogin();
                return;
            }

            if (!res.ok) {
                const i18n = getCardI18n();
                showSwalNotice('error', i18n.operationFailed || 'Operation failed.');
                return;
            }

            const json = await res.json();
            const createdRequestId = json.data?.request_id ?? json.request_id ?? null;

            const cached = relationshipCache.get(targetId);
            const followingState = cached?.data?.following ?? false;
            relationshipCache.set(targetId, {
                data: { following: followingState, friendship_state: 'outgoing_pending', request_id: createdRequestId },
                timestamp: Date.now()
            });

            if (currentTargetId === targetId) {
                const currentRel = relationshipCache.get(targetId)?.data;
                renderSocialState(targetId, currentRel);
            }

            const i18n = getCardI18n();
            showSwalNotice('success', i18n.friendRequestSentSuccess || 'Friend request sent.');
        } catch (_) {
            const i18n = getCardI18n();
            showSwalNotice('error', i18n.operationFailed || 'Operation failed.');
        } finally {
            if (friendReqBtn) friendReqBtn.disabled = false;
            if (friendSpinner) friendSpinner.hidden = true;
        }
    };

    const handleAcceptFriendClick = async () => {
        const targetId = currentTargetId;
        const requestId = currentRequestId;
        if (!targetId || !requestId) return;
        const cardEl = document.getElementById('user-hover-card');

        const acceptBtn = cardEl.querySelector('[data-card-friend-accept-btn]');
        const rejectBtn = cardEl.querySelector('[data-card-friend-reject-btn]');
        if (acceptBtn) acceptBtn.disabled = true;
        if (rejectBtn) rejectBtn.disabled = true;

        const rawUrl = cardEl.dataset.friendAcceptUrl || '/api/v1/social/friend-accept/:id';
        const url = resolveUrl(rawUrl, requestId);

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });

            if (res.status === 401) {
                redirectToLogin();
                return;
            }

            if (!res.ok) {
                const i18n = getCardI18n();
                showSwalNotice('error', i18n.operationFailed || 'Operation failed.');
                return;
            }

            const cached = relationshipCache.get(targetId);
            const followingState = cached?.data?.following ?? false;
            relationshipCache.set(targetId, {
                data: { following: followingState, friendship_state: 'friends', request_id: null },
                timestamp: Date.now()
            });

            if (currentTargetId === targetId) {
                const currentRel = relationshipCache.get(targetId)?.data;
                renderSocialState(targetId, currentRel);
            }

            const i18n = getCardI18n();
            showSwalNotice('success', i18n.friendAcceptedSuccess || 'Friend request accepted.');
        } catch (_) {
            const i18n = getCardI18n();
            showSwalNotice('error', i18n.operationFailed || 'Operation failed.');
        } finally {
            if (acceptBtn) acceptBtn.disabled = false;
            if (rejectBtn) rejectBtn.disabled = false;
        }
    };

    const handleRejectFriendClick = async () => {
        const targetId = currentTargetId;
        const requestId = currentRequestId;
        if (!targetId || !requestId) return;
        const cardEl = document.getElementById('user-hover-card');

        const acceptBtn = cardEl.querySelector('[data-card-friend-accept-btn]');
        const rejectBtn = cardEl.querySelector('[data-card-friend-reject-btn]');
        if (acceptBtn) acceptBtn.disabled = true;
        if (rejectBtn) rejectBtn.disabled = true;

        const rawUrl = cardEl.dataset.friendRejectUrl || '/api/v1/social/friend-reject/:id';
        const url = resolveUrl(rawUrl, requestId);

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });

            if (res.status === 401) {
                redirectToLogin();
                return;
            }

            if (!res.ok) {
                const i18n = getCardI18n();
                showSwalNotice('error', i18n.operationFailed || 'Operation failed.');
                return;
            }

            const cached = relationshipCache.get(targetId);
            const followingState = cached?.data?.following ?? false;
            relationshipCache.set(targetId, {
                data: { following: followingState, friendship_state: 'none', request_id: null },
                timestamp: Date.now()
            });

            if (currentTargetId === targetId) {
                const currentRel = relationshipCache.get(targetId)?.data;
                renderSocialState(targetId, currentRel);
            }

            const i18n = getCardI18n();
            showSwalNotice('success', i18n.friendRejectedSuccess || 'Friend request rejected.');
        } catch (_) {
            const i18n = getCardI18n();
            showSwalNotice('error', i18n.operationFailed || 'Operation failed.');
        } finally {
            if (acceptBtn) acceptBtn.disabled = false;
            if (rejectBtn) rejectBtn.disabled = false;
        }
    };

    const handleRemoveFriendClick = async () => {
        const targetId = currentTargetId;
        if (!targetId) return;
        const cardEl = document.getElementById('user-hover-card');
        const username = activeTrigger?.dataset.username || '';
        const i18n = getCardI18n();

        if (typeof Swal !== 'undefined') {
            const confirmMsg = (i18n.removeFriendConfirm || 'Remove :username from friends?').replace(':username', username);
            const result = await Swal.fire({
                title: i18n.removeFriendTitle || 'Remove Friend',
                text: confirmMsg,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: i18n.removeFriendBtn || 'Yes, Remove',
                cancelButtonText: i18n.cancelBtn || 'Cancel',
            });
            if (!result.isConfirmed) return;
        }

        const removeBtn = cardEl.querySelector('[data-card-remove-friend-btn]');
        if (removeBtn) removeBtn.disabled = true;

        const rawUrl = cardEl.dataset.friendRemoveUrl || '/api/v1/social/friend-remove/:id';
        const url = resolveUrl(rawUrl, targetId);

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });

            if (res.status === 401) {
                redirectToLogin();
                return;
            }

            if (!res.ok) {
                showSwalNotice('error', i18n.operationFailed || 'Operation failed.');
                return;
            }

            const cached = relationshipCache.get(targetId);
            const followingState = cached?.data?.following ?? false;
            relationshipCache.set(targetId, {
                data: { following: followingState, friendship_state: 'none', request_id: null },
                timestamp: Date.now()
            });

            if (currentTargetId === targetId) {
                const currentRel = relationshipCache.get(targetId)?.data;
                renderSocialState(targetId, currentRel);
            }

            const successMsg = (i18n.friendRemovedSuccess || ':username removed from friends.').replace(':username', username);
            showSwalNotice('success', successMsg);
        } catch (_) {
            showSwalNotice('error', i18n.operationFailed || 'Operation failed.');
        } finally {
            if (removeBtn) removeBtn.disabled = false;
        }
    };

    const handleBlockClick = async () => {
        const targetId = currentTargetId;
        if (!targetId) return;
        const cardEl = document.getElementById('user-hover-card');
        const currentUserId = parseInt(cardEl?.dataset.currentUserId || '0', 10);
        const i18n = getCardI18n();

        if (currentUserId <= 0) {
            redirectToLogin();
            return;
        }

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
                    confirmButtonText: i18n.confirmBtn || '',
                    cancelButtonText: i18n.cancelBtn || '',
                });
                if (!result.isConfirmed) return;
            }

            try {
                const blockUrl = cardEl.dataset.blockUrl || '/api/v1/user-blocks';
                const res = await fetch(blockUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({ user_id: targetId })
                });

                if (res.status === 401) {
                    redirectToLogin();
                    return;
                }

                if (res.status === 403) {
                    showSwalNotice('error', i18n.forbidden || '');
                    return;
                }

                if (res.status === 429) {
                    showSwalNotice('warning', i18n.rateLimited || '');
                    return;
                }

                if (res.ok) {
                    blockedUsersSet.add(targetId);
                    applyBlockedPostsState();
                    closeCard();
                    const successMsg = (i18n.blockedSuccess || '').replace(':username', username);
                    showSwalNotice('success', successMsg);
                }
            } catch (_) {}
        } else {
            try {
                const rawUrl = cardEl.dataset.unblockUrl || '/api/v1/user-blocks/:id';
                const url = resolveUrl(rawUrl, targetId);
                const res = await fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    }
                });

                if (res.status === 401) {
                    redirectToLogin();
                    return;
                }

                if (res.status === 403) {
                    showSwalNotice('error', i18n.forbidden || '');
                    return;
                }

                if (res.ok) {
                    blockedUsersSet.delete(targetId);
                    applyBlockedPostsState();
                    closeCard();
                    const successMsg = (i18n.unblockedSuccess || ':username has been unblocked.').replace(':username', username);
                    showSwalNotice('success', successMsg);
                }
            } catch (_) {}
        }
    };

    const handleRetrySocial = () => {
        if (!currentTargetId) return;
        const thisUserId = currentTargetId;
        showSocialLoading();
        fetchRelationship(thisUserId).then(relData => {
            if (currentTargetId === thisUserId) {
                renderSocialState(thisUserId, relData);
            }
        }).catch(() => {
            if (currentTargetId === thisUserId) {
                showSocialError();
            }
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
                if (cardEl.getAttribute('aria-hidden') === 'false' && activeTrigger === btn) {
                    closeCard();
                } else {
                    openCard(btn, btn, true);
                }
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
                const isSideVisible = postbitEl?.querySelector('.postbit__side-panel') && window.getComputedStyle(postbitEl.querySelector('.postbit__side-panel')).display !== 'none';
                const triggerBtn = isSideVisible
                    ? (postbitEl?.querySelector('.postbit__member-info-btn--side') || postbitEl?.querySelector('[data-user-card-trigger]'))
                    : (postbitEl?.querySelector('.postbit__member-info-btn--header') || postbitEl?.querySelector('[data-user-card-trigger]') || el);

                if (cardEl.getAttribute('aria-hidden') === 'false' && (activeTrigger === triggerBtn || activeAnchor === el)) {
                    closeCard();
                } else {
                    openCard(triggerBtn || el, el, true);
                }
            });

            el.addEventListener('mouseenter', () => {
                if (window.innerWidth < 768 || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
                clearTimeout(leaveTimer);
                hoverTimer = setTimeout(() => {
                    const postbitEl = el.closest('.postbit');
                    const isSideVisible = postbitEl?.querySelector('.postbit__side-panel') && window.getComputedStyle(postbitEl.querySelector('.postbit__side-panel')).display !== 'none';
                    const triggerBtn = isSideVisible
                        ? (postbitEl?.querySelector('.postbit__member-info-btn--side') || postbitEl?.querySelector('[data-user-card-trigger]'))
                        : (postbitEl?.querySelector('.postbit__member-info-btn--header') || postbitEl?.querySelector('[data-user-card-trigger]') || el);

                    if (triggerBtn) {
                        openCard(triggerBtn, el, false);
                    }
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
        cardEl.addEventListener('focusout', (e) => {
            if (typeof Swal !== 'undefined' && Swal.isVisible()) return;
            scheduleClose();
        });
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

        const followBtn = cardEl.querySelector('[data-card-follow-btn]');
        if (followBtn && !followBtn.__followBound) {
            followBtn.__followBound = true;
            followBtn.addEventListener('click', handleFollowClick);
        }

        const friendReqBtn = cardEl.querySelector('[data-card-friend-req-btn]');
        if (friendReqBtn && !friendReqBtn.__friendReqBound) {
            friendReqBtn.__friendReqBound = true;
            friendReqBtn.addEventListener('click', handleFriendReqClick);
        }

        const acceptBtn = cardEl.querySelector('[data-card-friend-accept-btn]');
        if (acceptBtn && !acceptBtn.__acceptBound) {
            acceptBtn.__acceptBound = true;
            acceptBtn.addEventListener('click', handleAcceptFriendClick);
        }

        const rejectBtn = cardEl.querySelector('[data-card-friend-reject-btn]');
        if (rejectBtn && !rejectBtn.__rejectBound) {
            rejectBtn.__rejectBound = true;
            rejectBtn.addEventListener('click', handleRejectFriendClick);
        }

        const removeFriendBtn = cardEl.querySelector('[data-card-remove-friend-btn]');
        if (removeFriendBtn && !removeFriendBtn.__removeBound) {
            removeFriendBtn.__removeBound = true;
            removeFriendBtn.addEventListener('click', handleRemoveFriendClick);
        }

        const blockBtn = cardEl.querySelector('[data-card-block-btn]');
        if (blockBtn && !blockBtn.__blockBound) {
            blockBtn.__blockBound = true;
            blockBtn.addEventListener('click', handleBlockClick);
        }

        const retryBtn = cardEl.querySelector('[data-card-action="retry-social"]');
        if (retryBtn && !retryBtn.__retryBound) {
            retryBtn.__retryBound = true;
            retryBtn.addEventListener('click', handleRetrySocial);
        }
    };

    document.addEventListener('click', (e) => {
        const closeBtn = e.target.closest('[data-user-card-close]');
        if (closeBtn) {
            e.preventDefault();
            e.stopPropagation();
            closeCard(true);
            return;
        }

        const triggerBtn = e.target.closest('[data-user-card-trigger]');
        if (triggerBtn) {
            e.preventDefault();
            e.stopPropagation();
            const cardEl = document.getElementById('user-hover-card');
            if (cardEl && cardEl.getAttribute('aria-hidden') === 'false' && activeTrigger === triggerBtn) {
                closeCard();
            } else {
                openCard(triggerBtn, triggerBtn, true);
            }
            return;
        }

        const hoverEl = e.target.closest('[data-user-card-hover]');
        if (hoverEl) {
            if (e.ctrlKey || e.metaKey || e.button === 1) {
                return;
            }
            e.preventDefault();
            e.stopPropagation();
            const cardEl = document.getElementById('user-hover-card');
            const postbitEl = hoverEl.closest('.postbit');
            const isSideVisible = postbitEl?.querySelector('.postbit__side-panel') && window.getComputedStyle(postbitEl.querySelector('.postbit__side-panel')).display !== 'none';
            const triggerBtn = isSideVisible
                ? (postbitEl?.querySelector('.postbit__member-info-btn--side') || postbitEl?.querySelector('[data-user-card-trigger]'))
                : (postbitEl?.querySelector('.postbit__member-info-btn--header') || postbitEl?.querySelector('[data-user-card-trigger]') || hoverEl);

            if (cardEl && cardEl.getAttribute('aria-hidden') === 'false' && (activeTrigger === triggerBtn || activeAnchor === hoverEl)) {
                closeCard();
            } else {
                openCard(triggerBtn || hoverEl, hoverEl, true);
            }
            return;
        }

        const cardEl = document.getElementById('user-hover-card');
        if (!cardEl || cardEl.getAttribute('aria-hidden') === 'true') return;
        if (!cardEl.contains(e.target)) {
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
                closeCard(true);
            }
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
