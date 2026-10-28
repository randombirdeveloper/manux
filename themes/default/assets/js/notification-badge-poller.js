export function initNotificationBadgePoller() {
  if (typeof window === 'undefined' || typeof document === 'undefined') {
    return;
  }

  if (window.__notificationBadgePollerInitialized) {
    return;
  }
  window.__notificationBadgePollerInitialized = true;

  const metaUserId = parseInt(document.querySelector('meta[name="user-id"]')?.getAttribute('content') || '0', 10);
  const hasAuth = !!(
    document.querySelector('[data-action="open-notifications-drawer"]') ||
    document.querySelector('#user-menu-button') ||
    metaUserId > 0
  );

  if (!hasAuth) {
    return;
  }

  const endpoint = window.__appConfig?.api?.notificationsUnreadCount || document.querySelector('[data-notifications-unread-url]')?.dataset.notificationsUnreadUrl || '';
  if (!endpoint) {
    return;
  }
  let timerId = null;
  let lastPollTime = 0;
  const POLL_INTERVAL = 45000;
  const VISIBILITY_THRESHOLD = 30000;

  const updateAllIndicators = (count) => {
    const safeCount = Math.max(0, parseInt(count, 10) || 0);

    const indicators = document.querySelectorAll('.notification-indicator');
    indicators.forEach((ind) => {
      ind.style.display = safeCount > 0 ? '' : 'none';
    });

    const drawerCount = document.getElementById('notification-drawer-count');
    if (drawerCount) {
      drawerCount.textContent = String(safeCount);
      drawerCount.style.display = safeCount > 0 ? '' : 'none';
      if (safeCount > 0) {
        drawerCount.classList.remove('hidden');
      } else {
        drawerCount.classList.add('hidden');
      }
    }

    const mobileBadges = document.querySelectorAll('.mobile-bottom-bar-badge');
    mobileBadges.forEach((mb) => {
      mb.textContent = safeCount > 99 ? '99+' : String(safeCount);
      mb.style.display = safeCount > 0 ? '' : 'none';
    });

    document.dispatchEvent(new CustomEvent('notifications:unread-updated', {
      detail: { count: safeCount }
    }));
  };

  const pollUnreadCount = async () => {
    if (document.visibilityState !== 'visible') {
      return;
    }

    lastPollTime = Date.now();

    try {
      const res = await fetch(endpoint, {
        headers: {
          'Accept': 'application/json'
        }
      });

      if (res.status === 401 || res.status === 403) {
        if (timerId !== null) {
          clearInterval(timerId);
          timerId = null;
        }
        return;
      }

      if (res.ok) {
        const json = await res.json();
        const unreadCount = typeof json.unread_count === 'number' ? json.unread_count : 0;
        updateAllIndicators(unreadCount);
      }
    } catch (_) {}
  };

  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') {
      if (Date.now() - lastPollTime >= VISIBILITY_THRESHOLD) {
        pollUnreadCount();
      }
    }
  });

  timerId = setInterval(pollUnreadCount, POLL_INTERVAL);
}
