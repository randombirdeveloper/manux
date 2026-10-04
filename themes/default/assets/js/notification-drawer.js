import { getDrawer, getBackdrop, getListContainer, getCsrfToken, openDrawer, closeDrawer, updateHeaderIndicators } from './notification-drawer/NotificationDrawerDom.js';
import { renderSkeletons, renderList } from './notification-drawer/NotificationDrawerRenderer.js';
import { fetchNotificationsData, markSingleRead, markAllRead } from './notification-drawer/NotificationDrawerApi.js';

export function initNotificationDrawer() {
  if (window.__notificationDrawerInitialized) {
    return;
  }
  window.__notificationDrawerInitialized = true;

  let notifications = [];
  let currentFilter = 'all';

  const renderCurrentList = () => {
    const listContainer = getListContainer();
    const drawer = getDrawer();
    renderList(listContainer, drawer, notifications, currentFilter, async (n, item) => {
      const wasUnread = n.unread;
      if (wasUnread) {
        n.unread = false;
        item.classList.remove('is-unread');
        const dot = item.querySelector('.drawer-unread-dot');
        if (dot) dot.remove();

        const currentUnread = notifications.filter((x) => x.unread).length;
        updateHeaderIndicators(currentUnread);

        const ok = await markSingleRead(getDrawer(), n.id, getCsrfToken());
        if (!ok) {
          n.unread = true;
          item.classList.add('is-unread');
          updateHeaderIndicators(notifications.filter((x) => x.unread).length);
        }
      }

      if (n.url) {
        window.location.href = n.url;
      }
    });
  };

  const loadNotifications = async () => {
    renderSkeletons(getListContainer());
    try {
      notifications = await fetchNotificationsData(getDrawer());
      const unreadCount = notifications.filter((n) => n.unread).length;
      updateHeaderIndicators(unreadCount);
      renderCurrentList();
    } catch {
      renderCurrentList();
    }
  };

  document.addEventListener('click', async (e) => {
    const trigger = e.target.closest('[data-action="open-notifications-drawer"]');
    if (trigger) {
      e.preventDefault();
      e.stopPropagation();
      openDrawer(loadNotifications);
      return;
    }

    if (e.target.closest('#notification-drawer-close') || e.target.closest('#notification-drawer-backdrop')) {
      closeDrawer();
      return;
    }

    const filterBtn = e.target.closest('.drawer-filter-btn');
    if (filterBtn) {
      const drawer = getDrawer();
      if (drawer) {
        drawer.querySelectorAll('.drawer-filter-btn').forEach((b) => b.classList.remove('is-active'));
        filterBtn.classList.add('is-active');
        currentFilter = filterBtn.dataset.filter || 'all';
        renderCurrentList();
      }
      return;
    }

    const markAllBtn = e.target.closest('#notification-drawer-mark-all');
    if (markAllBtn) {
      const drawer = getDrawer();
      const previousState = notifications.map((n) => ({ ...n }));
      notifications.forEach((n) => {
        n.unread = false;
      });

      if (drawer) {
        const unreadItems = drawer.querySelectorAll('.drawer-notification-item.is-unread');
        unreadItems.forEach((el) => {
          el.classList.remove('is-unread');
          const dot = el.querySelector('.drawer-unread-dot');
          if (dot) dot.remove();
        });
      }

      updateHeaderIndicators(0);

      try {
        const drawerEl = getDrawer();
        const ok = await markAllRead(drawerEl, getCsrfToken());
        if (ok) {
          const successMsg = drawerEl?.dataset.successMarkAll || '';
          if (typeof window.Swal !== 'undefined' && successMsg) {
            window.Swal.fire({
              icon: 'success',
              title: successMsg,
              toast: true,
              position: 'top-end',
              showConfirmButton: false,
              timer: 2000
            });
          }
        } else {
          throw new Error();
        }
      } catch {
        notifications = previousState;
        renderCurrentList();
        const unreadCount = notifications.filter((n) => n.unread).length;
        updateHeaderIndicators(unreadCount);
      }
      return;
    }
  });

  document.addEventListener('keydown', (e) => {
    const drawer = getDrawer();
    if (e.key === 'Escape' && drawer && drawer.classList.contains('is-open')) {
      closeDrawer();
    }
  });
}
