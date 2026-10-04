import { getCardI18n, getCsrfToken, resolveUrl, redirectToLogin, showSwalNotice } from './HoverCardDomUtils.js';

export class HoverCardSocialActions {
    constructor() {
        this.relationshipCache = new Map();
        this.pendingRelationshipRequests = new Map();
        this.currentRequestId = null;
    }

    clearCache() {
        this.relationshipCache.clear();
        this.pendingRelationshipRequests.clear();
        this.currentRequestId = null;
    }

    getCachedRelationship(targetId) {
        const cached = this.relationshipCache.get(targetId);
        if (cached && Date.now() - cached.timestamp < 30000) {
            return cached.data;
        }
        return null;
    }

    async fetchRelationship(targetId) {
        const cardEl = document.getElementById('user-hover-card');
        if (!cardEl) return null;
        const currentUserId = parseInt(cardEl.dataset.currentUserId || '0', 10);
        if (currentUserId <= 0 || cardEl.dataset.socialEnabled !== 'true' || currentUserId === targetId) return null;
        const cached = this.getCachedRelationship(targetId);
        if (cached) return cached;
        if (this.pendingRelationshipRequests.has(targetId)) return this.pendingRelationshipRequests.get(targetId);

        const promise = (async () => {
            try {
                const res = await fetch(resolveUrl(cardEl.dataset.relationshipUrl || '/api/v1/social/relationship/:id', targetId), { headers: { Accept: 'application/json' } });
                if (res.ok) {
                    const json = await res.json();
                    const data = json.data ?? json;
                    this.relationshipCache.set(targetId, { data, timestamp: Date.now() });
                    return data;
                }
                throw new Error('Relationship fetch failed');
            } finally {
                this.pendingRelationshipRequests.delete(targetId);
            }
        })();
        this.pendingRelationshipRequests.set(targetId, promise);
        return promise;
    }

    renderSocialState(targetId, relData, currentTargetId) {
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
            [followBtn, friendReqBtn, friendPending, friendIncoming, friendsStatus, removeFriendBtn].forEach(el => { if (el) el.hidden = true; });
            this.updateDangerGroupVisibility();
            return;
        }

        const isFollowing = Boolean(relData.following);
        if (followBtn && followLabel && followIcon) {
            followBtn.hidden = false;
            followBtn.disabled = false;
            if (followSpinner) followSpinner.hidden = true;
            followLabel.textContent = isFollowing ? (i18n.unfollow || 'Unfollow') : (i18n.follow || 'Follow');
            followIcon.className = isFollowing ? 'fa-solid fa-user-minus' : 'fa-solid fa-user-plus';
            followBtn.dataset.following = isFollowing ? 'true' : 'false';
        }

        const friendshipState = relData.friendship_state || 'none';
        this.currentRequestId = relData.request_id ? parseInt(relData.request_id, 10) : null;

        if (friendReqBtn) {
            friendReqBtn.hidden = friendshipState !== 'none';
            friendReqBtn.disabled = false;
            const friendSpinner = friendReqBtn.querySelector('[data-card-friend-spinner]');
            if (friendSpinner) friendSpinner.hidden = true;
        }
        if (friendPending) friendPending.hidden = friendshipState !== 'outgoing_pending';
        if (friendIncoming) {
            friendIncoming.hidden = friendshipState !== 'incoming_pending';
            const acceptBtn = cardEl.querySelector('[data-card-friend-accept-btn]');
            const rejectBtn = cardEl.querySelector('[data-card-friend-reject-btn]');
            if (acceptBtn) { acceptBtn.disabled = false; acceptBtn.dataset.requestId = String(this.currentRequestId || ''); }
            if (rejectBtn) { rejectBtn.disabled = false; rejectBtn.dataset.requestId = String(this.currentRequestId || ''); }
        }
        if (friendsStatus) friendsStatus.hidden = friendshipState !== 'friends';
        if (removeFriendBtn) {
            removeFriendBtn.hidden = friendshipState !== 'friends';
            removeFriendBtn.disabled = false;
        }
        this.updateDangerGroupVisibility();
    }

    updateDangerGroupVisibility() {
        const cardEl = document.getElementById('user-hover-card');
        if (!cardEl) return;
        const dangerGroup = cardEl.querySelector('[data-card-danger-group]');
        const removeFriendBtn = cardEl.querySelector('[data-card-remove-friend-btn]');
        const blockBtn = cardEl.querySelector('[data-card-block-btn]');
        if (dangerGroup) dangerGroup.hidden = (!removeFriendBtn || removeFriendBtn.hidden) && (!blockBtn || blockBtn.hidden);
    }

    showSocialLoading() {
        const cardEl = document.getElementById('user-hover-card');
        if (!cardEl) return;
        const sg = cardEl.querySelector('[data-card-social-group]'), sl = cardEl.querySelector('[data-card-social-loading]');
        const sc = cardEl.querySelector('[data-card-social-content]'), sr = cardEl.querySelector('[data-card-social-retry]');
        if (sg) sg.hidden = false;
        if (sl) sl.hidden = false;
        if (sc) sc.hidden = true;
        if (sr) sr.hidden = true;
    }

    showSocialError() {
        const cardEl = document.getElementById('user-hover-card');
        if (!cardEl) return;
        const sl = cardEl.querySelector('[data-card-social-loading]'), sc = cardEl.querySelector('[data-card-social-content]'), sr = cardEl.querySelector('[data-card-social-retry]');
        if (sl) sl.hidden = true;
        if (sc) sc.hidden = true;
        if (sr) sr.hidden = false;
    }

    async executeSocialAction(url, onOk, customNotice = null) {
        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': getCsrfToken() }
            });
            if (res.status === 401) { redirectToLogin(); return false; }
            if (!res.ok) { showSwalNotice('error', getCardI18n().operationFailed || ''); return false; }
            const json = await res.json().catch(() => ({}));
            onOk(json);
            if (customNotice) showSwalNotice('success', customNotice);
            return true;
        } catch (_) {
            showSwalNotice('error', getCardI18n().operationFailed || '');
            return false;
        }
    }

    async handleFollowClick(targetId, currentTargetId) {
        const cardEl = document.getElementById('user-hover-card');
        if (!targetId || !cardEl) return;
        if (parseInt(cardEl.dataset.currentUserId || '0', 10) <= 0) { redirectToLogin(); return; }
        const followBtn = cardEl.querySelector('[data-card-follow-btn]'), followSpinner = cardEl.querySelector('[data-card-follow-spinner]');
        const isFollowing = followBtn?.dataset.following === 'true';
        if (followBtn) followBtn.disabled = true;
        if (followSpinner) followSpinner.hidden = false;
        const rawUrl = isFollowing ? (cardEl.dataset.unfollowUrl || '/api/v1/social/unfollow/:id') : (cardEl.dataset.followUrl || '/api/v1/social/follow/:id');
        await this.executeSocialAction(resolveUrl(rawUrl, targetId), () => {
            const cached = this.relationshipCache.get(targetId);
            this.relationshipCache.set(targetId, { data: { ...(cached?.data || { friendship_state: 'none', request_id: null }), following: !isFollowing }, timestamp: Date.now() });
            if (currentTargetId === targetId) this.renderSocialState(targetId, this.relationshipCache.get(targetId)?.data, currentTargetId);
        });
        if (followBtn) followBtn.disabled = false;
        if (followSpinner) followSpinner.hidden = true;
    }

    async handleFriendReqClick(targetId, currentTargetId) {
        const cardEl = document.getElementById('user-hover-card');
        if (!targetId || !cardEl) return;
        if (parseInt(cardEl.dataset.currentUserId || '0', 10) <= 0) { redirectToLogin(); return; }
        const btn = cardEl.querySelector('[data-card-friend-req-btn]'), spinner = cardEl.querySelector('[data-card-friend-spinner]');
        if (btn) btn.disabled = true;
        if (spinner) spinner.hidden = false;
        const url = resolveUrl(cardEl.dataset.friendRequestUrl || '/api/v1/social/friend-request/:id', targetId);
        await this.executeSocialAction(url, (json) => {
            const reqId = json.data?.request_id ?? json.request_id ?? null;
            const followingState = this.relationshipCache.get(targetId)?.data?.following ?? false;
            this.relationshipCache.set(targetId, { data: { following: followingState, friendship_state: 'outgoing_pending', request_id: reqId }, timestamp: Date.now() });
            if (currentTargetId === targetId) this.renderSocialState(targetId, this.relationshipCache.get(targetId)?.data, currentTargetId);
        }, getCardI18n().friendRequestSentSuccess || '');
        if (btn) btn.disabled = false;
        if (spinner) spinner.hidden = true;
    }

    async handleFriendResponse(accept, targetId, currentTargetId) {
        const reqId = this.currentRequestId, cardEl = document.getElementById('user-hover-card');
        if (!targetId || !reqId || !cardEl) return;
        const acceptBtn = cardEl.querySelector('[data-card-friend-accept-btn]'), rejectBtn = cardEl.querySelector('[data-card-friend-reject-btn]');
        if (acceptBtn) acceptBtn.disabled = true;
        if (rejectBtn) rejectBtn.disabled = true;
        const rawUrl = accept ? (cardEl.dataset.friendAcceptUrl || '/api/v1/social/friend-accept/:id') : (cardEl.dataset.friendRejectUrl || '/api/v1/social/friend-reject/:id');
        const notice = accept ? (getCardI18n().friendAcceptedSuccess || '') : (getCardI18n().friendRejectedSuccess || '');
        await this.executeSocialAction(resolveUrl(rawUrl, reqId), () => {
            const followingState = this.relationshipCache.get(targetId)?.data?.following ?? false;
            this.relationshipCache.set(targetId, { data: { following: followingState, friendship_state: accept ? 'friends' : 'none', request_id: null }, timestamp: Date.now() });
            if (currentTargetId === targetId) this.renderSocialState(targetId, this.relationshipCache.get(targetId)?.data, currentTargetId);
        }, notice);
        if (acceptBtn) acceptBtn.disabled = false;
        if (rejectBtn) rejectBtn.disabled = false;
    }

    async handleRemoveFriendClick(targetId, currentTargetId, activeTrigger) {
        const cardEl = document.getElementById('user-hover-card'), username = cardEl?.querySelector('[data-card-username]')?.textContent || activeTrigger?.dataset?.username || activeTrigger?.closest?.('.postbit')?.dataset?.username || '', i18n = getCardI18n();
        if (!targetId || !cardEl) return;
        if (typeof Swal !== 'undefined') {
            const res = await Swal.fire({
                title: i18n.removeFriendTitle || '',
                text: (i18n.removeFriendConfirm || '').replace(':username', username),
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: i18n.removeFriendBtn || '',
                cancelButtonText: i18n.cancelBtn || '',
            });
            if (!res.isConfirmed) return;
        }
        const removeBtn = cardEl.querySelector('[data-card-remove-friend-btn]');
        if (removeBtn) removeBtn.disabled = true;
        await this.executeSocialAction(resolveUrl(cardEl.dataset.friendRemoveUrl || '/api/v1/social/friend-remove/:id', targetId), () => {
            const followingState = this.relationshipCache.get(targetId)?.data?.following ?? false;
            this.relationshipCache.set(targetId, { data: { following: followingState, friendship_state: 'none', request_id: null }, timestamp: Date.now() });
            if (currentTargetId === targetId) this.renderSocialState(targetId, this.relationshipCache.get(targetId)?.data, currentTargetId);
        }, (i18n.friendRemovedSuccess || '').replace(':username', username));
        if (removeBtn) removeBtn.disabled = false;
    }
}
