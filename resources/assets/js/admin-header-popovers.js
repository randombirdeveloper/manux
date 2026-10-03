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
        emptyState.className = 'admin-popover-empty';
        const icon = createHeaderIcon(iconName);
        if (icon) {
            icon.classList.add('admin-popover-empty__icon');
            emptyState.appendChild(icon);
        }
        const textNode = document.createElement('span');
        textNode.textContent = text;
        emptyState.appendChild(textNode);
        return emptyState;
    }

    function createHeaderPopoverContent(title, time, body, isUnread) {
        const content = document.createElement('div');
        content.className = 'admin-popover-item__content';
        const header = document.createElement('div');
        header.className = 'admin-popover-item__header';
        const heading = document.createElement('h5');
        heading.className = 'admin-popover-item__title item-title';
        heading.textContent = title;
        const timeWrap = document.createElement('div');
        timeWrap.className = 'admin-popover-item__time-wrap';
        const timestamp = document.createElement('span');
        timestamp.className = 'admin-popover-item__time';
        timestamp.textContent = time;
        timeWrap.appendChild(timestamp);
        if (isUnread) {
            const dot = document.createElement('span');
            dot.className = 'admin-popover-item__unread-dot';
            timeWrap.appendChild(dot);
        }
        header.append(heading, timeWrap);
        const message = document.createElement('p');
        message.className = 'admin-popover-item__text item-text';
        message.textContent = body;
        content.append(header, message);
        return content;
    }

    function createMessagePopoverItem(message) {
        const item = document.createElement('div');
        item.className = `admin-popover-item header-popover-item${message.unread ? ' admin-popover-item--unread unread-item' : ''}`;
        item.dataset.msgId = String(message.id || '');
        const avatar = document.createElement('div');
        avatar.className = 'admin-popover-item__avatar';
        avatar.textContent = message.initials || uiText.privateMessageInitials || 'OM';
        item.append(avatar, createHeaderPopoverContent(message.sender || uiText.systemSender || 'System', message.time || '', message.excerpt || message.title || '', message.unread));
        return item;
    }

    function createNotificationPopoverItem(notification) {
        const item = document.createElement('div');
        item.className = `admin-popover-item header-popover-item${notification.unread ? ' admin-popover-item--unread unread-item' : ''}`;
        item.dataset.notifId = String(notification.id || '');
        const iconBox = document.createElement('div');
        iconBox.className = 'admin-popover-item__icon';
        const bellIcon = createHeaderIcon('fa-bell');
        if (bellIcon) iconBox.appendChild(bellIcon);
        item.append(iconBox, createHeaderPopoverContent(notification.title || '', notification.time || '', notification.text || '', notification.unread));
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
                    const container = element.closest('#header-messages-container') || element.closest('#header-messages-dropdown') || document.querySelector('#header-messages-container');
                    const encodedId = encodeURIComponent(id);
                    const template = container?.dataset?.viewMessageUrl || container?.dataset?.messageUrlTemplate || (window.AdminSpaNavigation?.getAdminBasePath ? `${window.AdminSpaNavigation.getAdminBasePath()}/messages/:id` : '/admin/messages/:id');
                    const targetUrl = template.includes('/0') ? template.replace(/\/0$/, '/' + encodedId) : (template.includes(':id') ? template.replace(':id', encodedId) : `${template}/${encodedId}`);
                    if (window.AdminSpaNavigation && typeof window.AdminSpaNavigation.visit === 'function') {
                        window.AdminSpaNavigation.visit(targetUrl);
                    } else {
                        window.location.href = targetUrl;
                    }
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

    function closeAllHeaderPopovers() {
        document.querySelectorAll('#header-messages-dropdown, #header-notifications-dropdown, #header-user-dropdown, #header-language-dropdown').forEach(d => d.classList.add('hidden'));
        document.querySelectorAll('#header-user-chevron').forEach(c => c.classList.remove('rotate-180'));
        const langBtnEl = document.querySelector('#header-language-toggle');
        if (langBtnEl) langBtnEl.setAttribute('aria-expanded', 'false');
    }

    function toggleHeaderDropdown(btn, containerId, dropdownId) {
        const container = btn.closest(containerId) || btn.parentElement;
        const dropdown = container?.querySelector(dropdownId);
        if (!dropdown) return;
        const willOpen = dropdown.classList.contains('hidden');
        closeAllHeaderPopovers();
        if (willOpen) {
            dropdown.classList.remove('hidden');
            btn.setAttribute('aria-expanded', 'true');
            const chevron = container.querySelector('#header-user-chevron');
            if (chevron) chevron.classList.add('rotate-180');
        }
    }

    document.addEventListener('click', (e) => {
        const langBtn = e.target.closest('#header-language-toggle');
        if (langBtn) {
            e.preventDefault();
            e.stopPropagation();
            toggleHeaderDropdown(langBtn, '#header-language-container', '#header-language-dropdown');
            return;
        }

        const msgBtn = e.target.closest('#header-messages-toggle');
        if (msgBtn) {
            e.preventDefault();
            e.stopPropagation();
            toggleHeaderDropdown(msgBtn, '#header-messages-container', '#header-messages-dropdown');
            return;
        }

        const notifBtn = e.target.closest('#header-notifications-toggle');
        if (notifBtn) {
            e.preventDefault();
            e.stopPropagation();
            toggleHeaderDropdown(notifBtn, '#header-notifications-container', '#header-notifications-dropdown');
            return;
        }

        const userBtn = e.target.closest('#header-user-toggle');
        if (userBtn) {
            e.preventDefault();
            e.stopPropagation();
            toggleHeaderDropdown(userBtn, '#header-user-container', '#header-user-dropdown');
            return;
        }

        const msgMarkAllBtn = e.target.closest('#header-messages-mark-all');
        if (msgMarkAllBtn) {
            e.preventDefault();
            e.stopPropagation();
            privateMessages.forEach(m => m.unread = false);
            renderMessages();
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const url = document.getElementById('header-messages-container')?.dataset.conversationsMarkAllUrl || window.__appConfig?.api?.conversationsMarkAllRead;
            if (url) fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken } }).catch(() => {});
            return;
        }

        const notifMarkAllBtn = e.target.closest('#header-notifications-mark-all');
        if (notifMarkAllBtn) {
            e.preventDefault();
            e.stopPropagation();
            notifications.forEach(n => n.unread = false);
            renderNotifications();
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const url = document.getElementById('header-notifications-container')?.dataset.notificationsMarkAllUrl || window.__appConfig?.api?.notificationsMarkAllRead;
            if (url) fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken } }).catch(() => {});
            return;
        }

        if (!e.target.closest('#header-messages-container, #header-notifications-container, #header-user-container, #header-language-container')) {
            closeAllHeaderPopovers();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAllHeaderPopovers();
    });
});
