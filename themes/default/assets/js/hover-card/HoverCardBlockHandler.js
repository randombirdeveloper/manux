import { getCardI18n, getCsrfToken, resolveUrl, redirectToLogin, showSwalNotice } from './HoverCardDomUtils.js';

export class HoverCardBlockHandler {
    constructor() {
        this.blockedUsersSet = new Set();
    }

    isBlocked(userId) {
        return this.blockedUsersSet.has(userId);
    }

    async initBlockedUsers() {
        const cardEl = document.getElementById('user-hover-card');
        if (!cardEl || parseInt(cardEl.dataset.currentUserId || '0', 10) <= 0 || cardEl.dataset.blockEnabled !== 'true') return;
        try {
            const res = await fetch(cardEl.dataset.blockUrl || '/api/v1/user-blocks', { headers: { Accept: 'application/json' } });
            if (res.ok) {
                const data = await res.json();
                (Array.isArray(data.data) ? data.data : (Array.isArray(data) ? data : [])).forEach(id => this.blockedUsersSet.add(parseInt(id, 10)));
                this.applyBlockedPostsState();
            }
        } catch (_) {}
    }

    applyBlockedPostsState() {
        document.querySelectorAll('.postbit').forEach(postEl => {
            const trigger = postEl.querySelector('[data-user-card-trigger]');
            const authorId = trigger ? parseInt(trigger.dataset.userId || '0', 10) : 0;
            if (authorId > 0 && this.blockedUsersSet.has(authorId)) {
                postEl.classList.add('postbit--blocked-user');
                this.ensureBlockedBanner(postEl);
            } else {
                postEl.classList.remove('postbit--blocked-user');
                postEl.querySelector('.postbit__blocked-banner')?.remove();
            }
        });
    }

    ensureBlockedBanner(postEl) {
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
            bodyWrap.classList.toggle('hidden', !isHidden);
            bodyWrap.classList.toggle('postbit__body-wrap--revealed', isHidden);
            toggleBtn.textContent = isHidden ? (i18n.hideContent || '') : (i18n.showContent || '');
        });
        banner.append(textSpan, toggleBtn);
        const headerEl = postEl.querySelector('.postbit__header');
        if (headerEl && headerEl.nextSibling) {
            postEl.insertBefore(banner, headerEl.nextSibling);
        } else {
            postEl.appendChild(banner);
        }
    }

    async handleBlockClick(currentTargetId, activeTrigger, closeCard) {
        const cardEl = document.getElementById('user-hover-card');
        const i18n = getCardI18n();
        if (!currentTargetId || !cardEl || parseInt(cardEl.dataset.currentUserId || '0', 10) <= 0) {
            redirectToLogin();
            return;
        }
        const username = cardEl?.querySelector('[data-card-username]')?.textContent || activeTrigger?.dataset?.username || activeTrigger?.closest?.('.postbit')?.dataset?.username || '';
        const isBlocked = this.blockedUsersSet.has(currentTargetId);
        if (!isBlocked) {
            if (typeof Swal !== 'undefined') {
                const res = await Swal.fire({
                    title: i18n.blockTitle || '',
                    text: (i18n.blockConfirm || '').replace(':username', username),
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: i18n.confirmBtn || '',
                    cancelButtonText: i18n.cancelBtn || '',
                });
                if (!res.isConfirmed) return;
            }
            try {
                const res = await fetch(cardEl.dataset.blockUrl || '/api/v1/user-blocks', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': getCsrfToken() },
                    body: JSON.stringify({ user_id: currentTargetId })
                });
                if (res.status === 401) { redirectToLogin(); return; }
                if (res.status === 403) { showSwalNotice('error', i18n.forbidden || ''); return; }
                if (res.status === 429) { showSwalNotice('warning', i18n.rateLimited || ''); return; }
                if (res.ok) {
                    this.blockedUsersSet.add(currentTargetId);
                    this.applyBlockedPostsState();
                    closeCard();
                    showSwalNotice('success', (i18n.blockedSuccess || '').replace(':username', username));
                }
            } catch (_) {}
        } else {
            try {
                const res = await fetch(resolveUrl(cardEl.dataset.unblockUrl || '/api/v1/user-blocks/:id', currentTargetId), {
                    method: 'DELETE',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': getCsrfToken() }
                });
                if (res.status === 401) { redirectToLogin(); return; }
                if (res.status === 403) { showSwalNotice('error', i18n.forbidden || ''); return; }
                if (res.ok) {
                    this.blockedUsersSet.delete(currentTargetId);
                    this.applyBlockedPostsState();
                    closeCard();
                    showSwalNotice('success', (i18n.unblockedSuccess || ':username has been unblocked.').replace(':username', username));
                }
            } catch (_) {}
        }
    }
}
