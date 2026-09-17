import { describe, it, expect, beforeEach, vi } from 'vitest';
import { initNotificationDrawer } from '../../themes/default/assets/js/notification-drawer.js';
import { routePath } from './routes.js';

describe('notification slide-over drawer', () => {
    beforeEach(() => {
        document.head.innerHTML = '<meta name="csrf-token" content="csrf-token-123" />';
        document.body.innerHTML = `
            <div id="notification-drawer-backdrop" class="notification-drawer-backdrop" hidden></div>
            <aside id="notification-drawer" class="notification-drawer" aria-hidden="true"
                   data-empty-title="Empty"
                   data-empty-desc="No notifications"
                   data-success-mark-all="All marked">
                <div class="notification-drawer__header">
                    <span id="notification-drawer-count" style="display: none;">0</span>
                    <button type="button" id="notification-drawer-mark-all">Mark all</button>
                    <button type="button" id="notification-drawer-close">Close</button>
                </div>
                <div class="notification-drawer__filters">
                    <button type="button" class="drawer-filter-btn is-active" data-filter="all">All</button>
                    <button type="button" class="drawer-filter-btn" data-filter="replies">Replies</button>
                </div>
                <div id="notification-drawer-items"></div>
            </aside>
            <a href="${routePath('notifications.index')}" class="btn--icon" data-action="open-notifications-drawer">
                <span class="notification-indicator"></span>
            </a>
        `;
        initNotificationDrawer();
    });

    it('opens drawer on trigger click and loads notifications', async () => {
        global.fetch = vi.fn().mockResolvedValue({
            ok: true,
            json: async () => [
                { id: 1, type: 'reply', title: 'New reply', text: 'Someone replied', time: '12:00', unread: true },
                { id: 2, type: 'badge', title: 'Badge earned', text: 'Nice job', time: '11:00', unread: false },
            ]
        });

        const trigger = document.querySelector('[data-action="open-notifications-drawer"]');
        trigger.click();

        const drawer = document.getElementById('notification-drawer');
        const backdrop = document.getElementById('notification-drawer-backdrop');

        expect(drawer.classList.contains('is-open')).toBe(true);
        expect(backdrop.classList.contains('is-open')).toBe(true);
        expect(drawer.getAttribute('aria-hidden')).toBe('false');

        await new Promise((r) => setTimeout(r, 10));

        const items = document.querySelectorAll('.drawer-notification-item');
        expect(items.length).toBe(2);
        expect(items[0].classList.contains('is-unread')).toBe(true);
    });

    it('closes drawer on close button click', () => {
        const drawer = document.getElementById('notification-drawer');
        const backdrop = document.getElementById('notification-drawer-backdrop');
        drawer.classList.add('is-open');
        backdrop.classList.add('is-open');

        const closeBtn = document.getElementById('notification-drawer-close');
        closeBtn.click();

        expect(drawer.classList.contains('is-open')).toBe(false);
        expect(backdrop.classList.contains('is-open')).toBe(false);
    });

    it('marks all notifications as read optimistically', async () => {
        global.fetch = vi.fn().mockResolvedValue({
            ok: true,
            json: async () => ({ status: 'success' })
        });

        const listContainer = document.getElementById('notification-drawer-items');
        listContainer.innerHTML = `
            <div class="drawer-notification-item is-unread" data-id="1">
                <span class="drawer-unread-dot"></span>
            </div>
        `;

        const markAllBtn = document.getElementById('notification-drawer-mark-all');
        markAllBtn.click();

        expect(document.querySelector('.drawer-notification-item.is-unread')).toBeNull();
        expect(document.querySelector('.drawer-unread-dot')).toBeNull();

        await new Promise((r) => setTimeout(r, 10));

        expect(global.fetch).toHaveBeenCalledWith(routePath('api.v1.post.notifications.mark_all_read'), expect.objectContaining({
            method: 'POST'
        }));
    });
});
