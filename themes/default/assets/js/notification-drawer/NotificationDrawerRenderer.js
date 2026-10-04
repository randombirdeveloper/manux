export const renderSkeletons = (listContainer) => {
  if (!listContainer) return;
  listContainer.innerHTML = `
    <div class="drawer-skeleton"></div>
    <div class="drawer-skeleton"></div>
    <div class="drawer-skeleton"></div>
    <div class="drawer-skeleton"></div>
  `;
};

export const filterNotifications = (notifications, currentFilter) => {
  return notifications.filter((n) => {
    if (currentFilter === 'all') return true;
    if (currentFilter === 'unread') return !!n.unread;
    if (currentFilter === 'replies') return n.type === 'reply' || n.type === 'new_reply';
    if (currentFilter === 'mentions') return n.type === 'mention' || n.type === 'new_mention';
    if (currentFilter === 'badges') return n.type === 'badge' || n.type === 'badge_earned';
    if (currentFilter === 'system') return n.type === 'system' || n.type === 'report_resolved' || n.type === 'thread_locked';
    return true;
  });
};

export const renderList = (listContainer, drawer, notifications, currentFilter, onItemClick) => {
  if (!listContainer || !drawer) return;

  const filtered = filterNotifications(notifications, currentFilter);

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

    item.addEventListener('click', () => {
      if (typeof onItemClick === 'function') {
        onItemClick(n, item);
      }
    });

    listContainer.appendChild(item);
  });
};
