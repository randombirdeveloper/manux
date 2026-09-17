document.addEventListener('DOMContentLoaded', () => {
    const uiText = document.querySelector('[data-swal-config]')?.dataset || {};
    const interpolate = (template, values) => window.AdminUtils?.interpolate(template, values) || Object.entries(values || {}).reduce(
        (result, [key, value]) => result.replaceAll(`:${key}`, String(value)),
        template || ''
    );

    let privateMessages = [];
    let notifications = [];

    function createHeaderIcon(iconName) {
        const tokens = String(iconName || '').match(/\bfa-[a-z0-9-]+\b/gi) || [];
        const safe = tokens.find(t => !['fa-solid', 'fa-regular', 'fa-brands'].includes(t.toLowerCase()));
        if (!safe) return null;
        const icon = document.createElement('i');
        icon.className = `fa-solid ${safe.toLowerCase()} shrink-0`;
        icon.setAttribute('aria-hidden', 'true');
        return icon;
    }

    function createHeaderEmptyState(iconName, text) {
        const emptyState = document.createElement('div');
        emptyState.className = 'p-6 text-center text-xs text-dark-muted';
        const icon = createHeaderIcon(iconName);
        if (icon) {
            icon.classList.add('text-brand-600', 'block', 'text-lg', 'mb-2', 'opacity-80');
            emptyState.appendChild(icon);
        }
        emptyState.appendChild(document.createTextNode(text));
        return emptyState;
    }

    function createHeaderPopoverContent(title, time, body) {
        const content = document.createElement('div');
        content.className = 'flex-1 min-w-0';
        const header = document.createElement('div');
        header.className = 'flex items-center justify-between gap-2';
        const heading = document.createElement('h5');
        heading.className = 'text-xs font-semibold text-white m-0 truncate item-title';
        heading.textContent = title;
        const timestamp = document.createElement('span');
        timestamp.className = 'text-[10px] text-dark-muted flex-shrink-0';
        timestamp.textContent = time;
        header.append(heading, timestamp);
        const message = document.createElement('p');
        message.className = 'text-xs text-dark-muted m-0 mt-1 line-clamp-1 item-text';
        message.textContent = body;
        content.append(header, message);
        return content;
    }

    function createHeaderUnreadIndicator() {
        const indicator = document.createElement('span');
        indicator.className = 'w-2 h-2 rounded-full bg-brand-600 flex-shrink-0 mt-1.5';
        return indicator;
    }

    function createMessagePopoverItem(message) {
        const item = document.createElement('div');
        item.className = `p-3.5 flex items-start gap-3 transition-colors cursor-pointer header-popover-item${message.unread ? ' unread-item bg-brand-600/5' : ''}`;
        item.dataset.msgId = String(message.id || '');
        const initials = document.createElement('div');
        initials.className = 'w-9 h-9 rounded-full bg-brand-600 text-white font-bold text-xs flex items-center justify-center flex-shrink-0 shadow-sm';
        initials.textContent = message.initials || uiText.privateMessageInitials || 'OM';
        item.append(initials, createHeaderPopoverContent(message.sender || uiText.systemSender || 'System', message.time || '', message.excerpt || message.title || ''));
        if (message.unread) item.appendChild(createHeaderUnreadIndicator());
        return item;
    }

    function createNotificationPopoverItem(notification) {
        const item = document.createElement('div');
        item.className = `p-3.5 flex items-start gap-3 transition-colors cursor-pointer header-popover-item${notification.unread ? ' unread-item bg-brand-600/5' : ''}`;
        item.dataset.notifId = String(notification.id || '');
        const iconBox = document.createElement('div');
        iconBox.className = 'w-9 h-9 rounded-xl bg-brand-500/15 text-brand-400 text-sm flex items-center justify-center flex-shrink-0';
        const bellIcon = createHeaderIcon('fa-bell');
        if (bellIcon) iconBox.appendChild(bellIcon);
        item.append(iconBox, createHeaderPopoverContent(notification.title || '', notification.time || '', notification.text || ''));
        if (notification.unread) item.appendChild(createHeaderUnreadIndicator());
        return item;
    }

    function renderMessages() {
        const lists = document.querySelectorAll('#header-messages-list');
        if (!lists.length) return;
        const unreadCount = privateMessages.filter(message => message.unread).length;

        document.querySelectorAll('#header-messages-badge').forEach(badge => {
            badge.textContent = unreadCount;
            badge.classList.toggle('hidden', unreadCount === 0);
        });
        document.querySelectorAll('#header-messages-unread-count').forEach(text => {
            text.textContent = interpolate(uiText.unreadTemplate, { count: unreadCount });
        });

        lists.forEach(messageList => {
            const items = privateMessages.length === 0
                ? [createHeaderEmptyState('fa-envelope-open', uiText.noMessages || '')]
                : privateMessages.slice(0, 5).map(createMessagePopoverItem);
            messageList.replaceChildren(...items);
            messageList.querySelectorAll('[data-msg-id]').forEach(element => {
                element.addEventListener('click', () => {
                    const id = element.dataset.msgId;
                    if (!id) return;
                    const container = element.closest('#header-messages-container') || element.closest('#header-messages-dropdown');
                    const template = container?.dataset?.viewMessageUrl || '/admin/ozel-mesajlar/view/0';
                    const encodedId = encodeURIComponent(id);
                    window.location.href = template.includes('/0') ? template.replace(/\/0$/, '/' + encodedId) : `${template}/${encodedId}`;
                });
            });
        });
    }

    function renderNotifications() {
        const lists = document.querySelectorAll('#header-notifications-list');
        if (!lists.length) return;
        const unreadCount = notifications.filter(notification => notification.unread).length;

        document.querySelectorAll('#header-notifications-badge').forEach(badge => {
            badge.textContent = unreadCount;
            badge.classList.toggle('hidden', unreadCount === 0);
        });
        document.querySelectorAll('#header-notifications-unread-count').forEach(text => {
            text.textContent = interpolate(uiText.unreadTemplate, { count: unreadCount });
        });

        lists.forEach(notificationList => {
            const items = notifications.length === 0
                ? [createHeaderEmptyState('fa-bell-slash', uiText.noNotifications || '')]
                : notifications.slice(0, 5).map(createNotificationPopoverItem);
            notificationList.replaceChildren(...items);
            notificationList.querySelectorAll('[data-notif-id]').forEach(element => {
                element.addEventListener('click', () => {
                    const id = Number(element.dataset.notifId);
                    const notification = notifications.find(item => item.id === id);
                    if (notification) {
                        notification.unread = false;
                        renderNotifications();
                    }
                });
            });
        });
    }

    async function loadPrivateMessagesFromDb() {
        try {
            const container = document.querySelector('#header-messages-container[data-conversations-url]') || document.querySelector('#header-messages-dropdown');
            const url = container?.dataset?.conversationsUrl || '';
            if (!url) return;
            const res = await fetch(url);
            if (res.ok) {
                const json = await res.json();
                if (json && Array.isArray(json.data)) {
                    privateMessages = json.data;
                    renderMessages();
                }
            }
        } catch {
            renderMessages();
        }
    }

    async function loadNotificationsFromDb() {
        try {
            const container = document.querySelector('#header-notifications-container[data-notifications-url]') || document.querySelector('#header-notifications-dropdown');
            const url = container?.dataset?.notificationsUrl || '';
            if (!url) return;
            const res = await fetch(url);
            if (res.ok) {
                const json = await res.json();
                if (json && Array.isArray(json.data)) {
                    notifications = json.data;
                    renderNotifications();
                }
            }
        } catch {
            renderNotifications();
        }
    }

    renderMessages();
    renderNotifications();
    loadPrivateMessagesFromDb();
    loadNotificationsFromDb();

    document.addEventListener('click', (e) => {
        const langBtn = e.target.closest('#header-language-toggle');
        if (langBtn) {
            e.preventDefault();
            e.stopPropagation();
            const container = langBtn.closest('#header-language-container') || langBtn.parentElement;
            const langDropdown = container?.querySelector('#header-language-dropdown');
            document.querySelectorAll('#header-messages-dropdown, #header-notifications-dropdown, #header-user-dropdown').forEach(d => d.classList.add('hidden'));
            document.querySelectorAll('#header-user-chevron').forEach(c => c.classList.remove('rotate-180'));
            if (langDropdown) {
                const willOpen = langDropdown.classList.contains('hidden');
                langDropdown.classList.toggle('hidden');
                langBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            }
            return;
        }

        if (!e.target.closest('#header-language-container')) {
            document.querySelectorAll('#header-language-dropdown').forEach(d => d.classList.add('hidden'));
            const langBtnEl = document.querySelector('#header-language-toggle');
            if (langBtnEl) langBtnEl.setAttribute('aria-expanded', 'false');
        }

        const msgBtn = e.target.closest('#header-messages-toggle');
        if (msgBtn) {
            e.preventDefault();
            e.stopPropagation();
            const container = msgBtn.closest('#header-messages-container') || msgBtn.parentElement;
            const dropdown = container?.querySelector('#header-messages-dropdown');
            document.querySelectorAll('#header-notifications-dropdown, #header-user-dropdown, #header-language-dropdown').forEach(d => d.classList.add('hidden'));
            document.querySelectorAll('#header-user-chevron').forEach(c => c.classList.remove('rotate-180'));
            if (dropdown) dropdown.classList.toggle('hidden');
            return;
        }

        const notifBtn = e.target.closest('#header-notifications-toggle');
        if (notifBtn) {
            e.preventDefault();
            e.stopPropagation();
            const container = notifBtn.closest('#header-notifications-container') || notifBtn.parentElement;
            const dropdown = container?.querySelector('#header-notifications-dropdown');
            document.querySelectorAll('#header-messages-dropdown, #header-user-dropdown, #header-language-dropdown').forEach(d => d.classList.add('hidden'));
            document.querySelectorAll('#header-user-chevron').forEach(c => c.classList.remove('rotate-180'));
            if (dropdown) dropdown.classList.toggle('hidden');
            return;
        }

        const userBtn = e.target.closest('#header-user-toggle');
        if (userBtn) {
            e.preventDefault();
            e.stopPropagation();
            const container = userBtn.closest('#header-user-container') || userBtn.parentElement;
            const dropdown = container?.querySelector('#header-user-dropdown');
            const chevron = container?.querySelector('#header-user-chevron');
            document.querySelectorAll('#header-messages-dropdown, #header-notifications-dropdown, #header-language-dropdown').forEach(d => d.classList.add('hidden'));
            if (dropdown) {
                const isHidden = dropdown.classList.toggle('hidden');
                if (chevron) chevron.classList.toggle('rotate-180', !isHidden);
            }
            return;
        }

        const msgMarkAllBtn = e.target.closest('#header-messages-mark-all');
        if (msgMarkAllBtn) {
            e.preventDefault();
            e.stopPropagation();
            privateMessages.forEach(m => m.unread = false);
            renderMessages();
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const conversationsMarkAllUrl = document.getElementById('header-messages-container')?.dataset.conversationsMarkAllUrl || window.__appConfig?.api?.conversationsMarkAllRead;
            if (!conversationsMarkAllUrl) return;
            fetch(conversationsMarkAllUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            }).catch(() => {});
            return;
        }

        const notifMarkAllBtn = e.target.closest('#header-notifications-mark-all');
        if (notifMarkAllBtn) {
            e.preventDefault();
            e.stopPropagation();
            notifications.forEach(n => n.unread = false);
            renderNotifications();
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const notificationsMarkAllUrl = document.getElementById('header-notifications-container')?.dataset.notificationsMarkAllUrl || window.__appConfig?.api?.notificationsMarkAllRead;
            if (!notificationsMarkAllUrl) return;
            fetch(notificationsMarkAllUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            }).catch(() => {});
            return;
        }

        if (!e.target.closest('#header-messages-container')) {
            document.querySelectorAll('#header-messages-dropdown').forEach(d => d.classList.add('hidden'));
        }
        if (!e.target.closest('#header-notifications-container')) {
            document.querySelectorAll('#header-notifications-dropdown').forEach(d => d.classList.add('hidden'));
        }
        if (!e.target.closest('#header-user-container')) {
            document.querySelectorAll('#header-user-dropdown').forEach(d => d.classList.add('hidden'));
            document.querySelectorAll('#header-user-chevron').forEach(c => c.classList.remove('rotate-180'));
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('#header-messages-dropdown, #header-notifications-dropdown, #header-user-dropdown, #header-language-dropdown').forEach(d => d.classList.add('hidden'));
            document.querySelectorAll('#header-user-chevron').forEach(c => c.classList.remove('rotate-180'));
            const langBtnEl = document.querySelector('#header-language-toggle');
            if (langBtnEl) langBtnEl.setAttribute('aria-expanded', 'false');
        }
    });
});
