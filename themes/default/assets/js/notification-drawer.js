export function initNotificationDrawer() {
  if (window.__notificationDrawerInitialized) {
    return;
  }
  window.__notificationDrawerInitialized = true;

  let notifications = [];
  let currentFilter = 'all';

  const getDrawer = () => document.getElementById('notification-drawer');
  const getBackdrop = () => document.getElementById('notification-drawer-backdrop');
  const getListContainer = () => document.getElementById('notification-drawer-items');
  const getBadge = () => document.getElementById('notification-drawer-count');

  const getCsrfToken = () => {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  };

  const openDrawer = () => {
    const drawer = getDrawer();
    const backdrop = getBackdrop();
    if (!drawer || !backdrop) return;

    drawer.classList.add('is-open');
    backdrop.classList.add('is-open');
    drawer.setAttribute('aria-hidden', 'false');
    backdrop.hidden = false;
    document.body.style.overflow = 'hidden';
    loadNotifications();
  };

  const closeDrawer = () => {
    const drawer = getDrawer();
    const backdrop = getBackdrop();
    if (!drawer || !backdrop) return;

    drawer.classList.remove('is-open');
    backdrop.classList.remove('is-open');
    drawer.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
    setTimeout(() => {
      if (!drawer.classList.contains('is-open')) {
        backdrop.hidden = true;
      }
    }, 250);
  };

  const updateHeaderIndicators = (unreadCount) => {
    const indicators = document.querySelectorAll('.notification-indicator');
    indicators.forEach((ind) => {
      ind.style.display = unreadCount > 0 ? '' : 'none';
    });
    const badge = getBadge();
    if (badge) {
      badge.textContent = String(unreadCount);
      badge.style.display = unreadCount > 0 ? '' : 'none';
    }
  };

  const renderSkeletons = () => {
    const listContainer = getListContainer();
    if (!listContainer) return;
    listContainer.innerHTML = `
      <div class="drawer-skeleton"></div>
      <div class="drawer-skeleton"></div>
      <div class="drawer-skeleton"></div>
      <div class="drawer-skeleton"></div>
    `;
  };

  const renderList = () => {
    const listContainer = getListContainer();
    const drawer = getDrawer();
    if (!listContainer || !drawer) return;

    const filtered = notifications.filter((n) => {
      if (currentFilter === 'all') return true;
      if (currentFilter === 'unread') return !!n.unread;
      if (currentFilter === 'replies') return n.type === 'reply' || n.type === 'new_reply';
      if (currentFilter === 'mentions') return n.type === 'mention' || n.type === 'new_mention';
      if (currentFilter === 'badges') return n.type === 'badge' || n.type === 'badge_earned';
      if (currentFilter === 'system') return n.type === 'system' || n.type === 'report_resolved' || n.type === 'thread_locked';
      return true;
    });

    if (filtered.length === 0) {
      const emptyTitle = drawer.dataset.emptyTitle || '';
      const emptyDesc = drawer.dataset.emptyDesc || '';
      listContainer.innerHTML = `
        <div class="drawer-empty-state">
          <i class="fa-regular fa-bell-slash drawer-empty-state__icon" aria-hidden="true"></i>
          <div class="drawer-empty-state__title">${emptyTitle}</div>
          <p class="drawer-empty-state__desc">${emptyDesc}</p>
        </div>
      `;
      return;
    }

    listContainer.innerHTML = '';
    filtered.forEach((n) => {
      const item = document.createElement('div');
      item.className = 'drawer-notification-item' + (n.unread ? ' is-unread' : '');
      item.dataset.id = String(n.id);
      if (n.url) item.dataset.url = n.url;

      const iconDiv = document.createElement('div');
      iconDiv.className = 'drawer-notification-item__icon';
      const iconI = document.createElement('i');
      const iconClass = n.icon || 'fa-bell';
      iconI.className = `fa-solid ${iconClass}`;
      iconI.setAttribute('aria-hidden', 'true');
      iconDiv.appendChild(iconI);

      const contentDiv = document.createElement('div');
      contentDiv.className = 'drawer-notification-item__content';

      const titleDiv = document.createElement('div');
      titleDiv.className = 'drawer-notification-item__title';
      titleDiv.textContent = n.title || '';

      const textDiv = document.createElement('div');
      textDiv.className = 'drawer-notification-item__text';
      textDiv.textContent = n.text || '';

      const metaDiv = document.createElement('div');
      metaDiv.className = 'drawer-notification-item__meta';
      const clockI = document.createElement('i');
      clockI.className = 'fa-regular fa-clock text-[10px]';
      clockI.setAttribute('aria-hidden', 'true');
      const timeSpan = document.createElement('span');
      timeSpan.textContent = n.time || '';
      metaDiv.appendChild(clockI);
      metaDiv.appendChild(timeSpan);

      contentDiv.appendChild(titleDiv);
      contentDiv.appendChild(textDiv);
      contentDiv.appendChild(metaDiv);

      item.appendChild(iconDiv);
      item.appendChild(contentDiv);

      if (n.unread) {
        const dot = document.createElement('span');
        dot.className = 'drawer-unread-dot';
        dot.setAttribute('aria-hidden', 'true');
        item.appendChild(dot);
      }

      item.addEventListener('click', async () => {
        const wasUnread = n.unread;
        if (wasUnread) {
          n.unread = false;
          item.classList.remove('is-unread');
          const dot = item.querySelector('.drawer-unread-dot');
          if (dot) dot.remove();

          const currentUnread = notifications.filter((x) => x.unread).length;
          updateHeaderIndicators(currentUnread);

          try {
            const drawerEl = getDrawer();
            const readUrl = drawerEl?.dataset?.endpointRead ? drawerEl.dataset.endpointRead.replace(':id', encodeURIComponent(String(n.id))) : '';
            if (!readUrl) return;
            const resp = await fetch(readUrl, {
              method: 'POST',
              headers: {
                'Accept': 'application/json',
                'X-CSRF-Token': getCsrfToken()
              }
            });
            if (!resp.ok) {
              n.unread = true;
              item.classList.add('is-unread');
              updateHeaderIndicators(notifications.filter((x) => x.unread).length);
            }
          } catch (_) {
            n.unread = true;
            item.classList.add('is-unread');
            updateHeaderIndicators(notifications.filter((x) => x.unread).length);
          }
        }

        if (n.url) {
          window.location.href = n.url;
        }
      });

      listContainer.appendChild(item);
    });
  };

  const loadNotifications = async () => {
    renderSkeletons();
    try {
      const drawerEl = getDrawer();
      const listUrl = drawerEl?.dataset?.endpointNotifications || window.__appConfig?.api?.notifications || '';
      if (!listUrl) { renderList(); return; }
      const res = await fetch(listUrl, {
        headers: {
          'Accept': 'application/json'
        }
      });
      if (res.ok) {
        const json = await res.json();
        let items = [];
        if (Array.isArray(json)) {
          items = json;
        } else if (json && json.data) {
          items = Array.isArray(json.data) ? json.data : (json.data.items || []);
        } else if (json && json.items) {
          items = json.items;
        }
        notifications = items;
        const unreadCount = notifications.filter((n) => n.unread).length;
        updateHeaderIndicators(unreadCount);
        renderList();
      } else {
        renderList();
      }
    } catch (_) {
      renderList();
    }
  };

  document.addEventListener('click', async (e) => {
    const trigger = e.target.closest('[data-action="open-notifications-drawer"]');
    if (trigger) {
      e.preventDefault();
      e.stopPropagation();
      openDrawer();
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
        renderList();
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
        const markAllUrl = drawerEl?.dataset?.endpointMarkAll || window.__appConfig?.api?.notificationsMarkAllRead || '';
        if (!markAllUrl) return;
        const res = await fetch(markAllUrl, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken()
          }
        });

        if (res.ok) {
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
      } catch (_) {
        notifications = previousState;
        renderList();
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
