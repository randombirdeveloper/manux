export const fetchNotificationsData = async (drawerEl) => {
  const listUrl = drawerEl?.dataset?.endpointNotifications || window.__appConfig?.api?.notifications || '';
  if (!listUrl) {
    return [];
  }
  const res = await fetch(listUrl, {
    headers: {
      'Accept': 'application/json'
    }
  });
  if (!res.ok) {
    return [];
  }
  const json = await res.json();
  if (Array.isArray(json)) {
    return json;
  }
  if (json && json.data) {
    return Array.isArray(json.data) ? json.data : (json.data.items || []);
  }
  if (json && json.items) {
    return json.items;
  }
  return [];
};

export const markSingleRead = async (drawerEl, id, csrfToken) => {
  const readUrl = drawerEl?.dataset?.endpointRead ? drawerEl.dataset.endpointRead.replace(/(:id|%3Aid)/gi, encodeURIComponent(String(id))) : '';
  if (!readUrl) return false;
  const resp = await fetch(readUrl, {
    method: 'POST',
    headers: {
      'Accept': 'application/json',
      'X-CSRF-Token': csrfToken
    }
  });
  return resp.ok;
};

export const markAllRead = async (drawerEl, csrfToken) => {
  const markAllUrl = drawerEl?.dataset?.endpointMarkAll || window.__appConfig?.api?.notificationsMarkAllRead || '';
  if (!markAllUrl) return false;
  const res = await fetch(markAllUrl, {
    method: 'POST',
    headers: {
      'Accept': 'application/json',
      'X-CSRF-Token': csrfToken
    }
  });
  return res.ok;
};
