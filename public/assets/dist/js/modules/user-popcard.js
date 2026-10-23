document.addEventListener('DOMContentLoaded', () => {
    let popover = document.getElementById('user-popcard-container');
    if (!popover) {
        popover = document.createElement('div');
        popover.id = 'user-popcard-container';
        popover.className = 'user-popcard hidden';
        popover.setAttribute('role', 'tooltip');
        popover.setAttribute('aria-hidden', 'true');
        document.body.appendChild(popover);
    }

    let hideTimeout = null;
    let showTimeout = null;

    function renderPopcard(target) {
        const username = target.dataset.popUsername || '';
        const avatar = target.dataset.popAvatar || '';
        const role = target.dataset.popRole || '';
        const reputation = target.dataset.popReputation || '0';
        const postsCount = target.dataset.popPosts || '0';
        const profileUrl = target.dataset.popUrl || `/user/${username}`;
        const dmUrl = `/messages/new?user=${username}`;

        popover.replaceChildren();

        const banner = document.createElement('div');
        banner.className = 'user-popcard-banner';

        const body = document.createElement('div');
        body.className = 'user-popcard-body';

        const avatarWrap = document.createElement('div');
        avatarWrap.className = 'user-popcard-avatar-wrap';

        if (avatar) {
            const img = document.createElement('img');
            img.src = avatar;
            img.alt = username;
            img.className = 'user-popcard-avatar';
            avatarWrap.appendChild(img);
        } else {
            const placeholder = document.createElement('div');
            placeholder.className = 'user-popcard-avatar user-popcard-avatar--placeholder';
            placeholder.textContent = username.charAt(0).toUpperCase();
            avatarWrap.appendChild(placeholder);
        }

        const nameEl = document.createElement('a');
        nameEl.href = profileUrl;
        nameEl.className = 'user-popcard-username';
        nameEl.textContent = username;

        const roleEl = document.createElement('div');
        roleEl.className = 'user-popcard-role';
        roleEl.textContent = role;

        const lang = (document.documentElement.lang || 'tr').toLowerCase().slice(0, 2);
        const labels = {
            tr: { posts: 'Gönderiler', reputation: 'İtibar', viewProfile: 'Profili Gör', message: 'Mesaj' },
            de: { posts: 'Beiträge', reputation: 'Reputation', viewProfile: 'Profil ansehen', message: 'Nachricht' },
            en: { posts: 'Posts', reputation: 'Reputation', viewProfile: 'View Profile', message: 'Message' }
        }[lang] || { posts: 'Gönderiler', reputation: 'İtibar', viewProfile: 'Profili Gör', message: 'Mesaj' };

        const statsGrid = document.createElement('div');
        statsGrid.className = 'user-popcard-stats';

        const stat1 = document.createElement('div');
        stat1.className = 'user-popcard-stat';
        const stat1Val = document.createElement('span');
        stat1Val.className = 'user-popcard-stat-val';
        stat1Val.textContent = postsCount;
        const stat1Lbl = document.createElement('span');
        stat1Lbl.className = 'user-popcard-stat-lbl';
        stat1Lbl.textContent = labels.posts;
        stat1.append(stat1Val, stat1Lbl);

        const stat2 = document.createElement('div');
        stat2.className = 'user-popcard-stat';
        const stat2Val = document.createElement('span');
        stat2Val.className = 'user-popcard-stat-val';
        stat2Val.textContent = reputation;
        const stat2Lbl = document.createElement('span');
        stat2Lbl.className = 'user-popcard-stat-lbl';
        stat2Lbl.textContent = labels.reputation;
        stat2.append(stat2Val, stat2Lbl);

        statsGrid.append(stat1, stat2);

        const actions = document.createElement('div');
        actions.className = 'user-popcard-actions';

        const profileBtn = document.createElement('a');
        profileBtn.href = profileUrl;
        profileBtn.className = 'btn btn-secondary btn-sm';
        profileBtn.textContent = labels.viewProfile;

        const dmBtn = document.createElement('a');
        dmBtn.href = dmUrl;
        dmBtn.className = 'btn btn-primary btn-sm';
        const dmIcon = document.createElement('i');
        dmIcon.className = 'fa-solid fa-paper-plane';
        dmIcon.setAttribute('aria-hidden', 'true');
        const dmSpan = document.createElement('span');
        dmSpan.textContent = labels.message;
        dmBtn.append(dmIcon, dmSpan);

        actions.append(profileBtn, dmBtn);

        body.append(avatarWrap, nameEl, roleEl, statsGrid, actions);
        popover.append(banner, body);

        const rect = target.getBoundingClientRect();
        const top = rect.bottom + window.scrollY + 8;
        const left = Math.max(16, Math.min(rect.left + window.scrollX, window.innerWidth - 300));

        if (window.CspStyleRegistry && typeof window.CspStyleRegistry.apply === 'function') {
            window.CspStyleRegistry.apply(popover, {
                position: 'absolute',
                top: `${top}px`,
                left: `${left}px`,
                'z-index': '850'
            });
        }

        popover.classList.remove('hidden');
        popover.setAttribute('aria-hidden', 'false');
    }

    document.querySelectorAll('[data-user-popcard]').forEach((target) => {
        target.addEventListener('mouseenter', () => {
            clearTimeout(hideTimeout);
            showTimeout = setTimeout(() => {
                renderPopcard(target);
            }, 300);
        });

        target.addEventListener('mouseleave', () => {
            clearTimeout(showTimeout);
            hideTimeout = setTimeout(() => {
                popover.classList.add('hidden');
                popover.setAttribute('aria-hidden', 'true');
            }, 300);
        });
    });

    popover.addEventListener('mouseenter', () => {
        clearTimeout(hideTimeout);
    });

    popover.addEventListener('mouseleave', () => {
        hideTimeout = setTimeout(() => {
            popover.classList.add('hidden');
            popover.setAttribute('aria-hidden', 'true');
        }, 300);
    });
});
