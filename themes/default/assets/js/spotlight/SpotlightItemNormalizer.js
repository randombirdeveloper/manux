export function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}

export function highlightMatch(text, query) {
  if (!query) return escapeHtml(text);
  const escaped = escapeHtml(text);
  const escapedQuery = escapeHtml(query);
  const regex = new RegExp(`(${escapedQuery.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
  return escaped.replace(regex, '<strong class="spotlight-match">$1</strong>');
}

export function normalizeItem(item, backdrop) {
  let type = (item.type || 'topics').toLowerCase();
  if (type === 'tool' || type === 'tools' || type === 'role' || (item.category && (item.category.toLowerCase().includes('araç') || item.category.toLowerCase().includes('tool') || item.category.toLowerCase().includes('werkzeug')))) {
    type = 'tools';
  } else if (type === 'user' || type === 'member' || type === 'members') {
    type = 'members';
  } else if (type === 'category' || type === 'categories') {
    type = 'categories';
  } else {
    type = 'topics';
  }

  let defaultCategory = backdrop?.dataset?.topics || 'Topics';
  if (type === 'categories') defaultCategory = backdrop?.dataset?.categories || 'Categories';
  else if (type === 'members') defaultCategory = backdrop?.dataset?.members || 'Members';
  else if (type === 'tools') defaultCategory = backdrop?.dataset?.tools || 'Tools';

  let defaultIcon = 'fa-comment';
  if (type === 'categories') defaultIcon = 'fa-folder-tree';
  else if (type === 'members') defaultIcon = 'fa-user';
  else if (type === 'tools') defaultIcon = 'fa-gears';

  let itemUrl = item.url;
  if (!itemUrl || itemUrl === '#') {
    const catPattern = backdrop?.dataset?.urlCategories;
    const memPattern = backdrop?.dataset?.urlMembers;
    const threadPattern = backdrop?.dataset?.urlThreads;
    if (type === 'categories') {
      const target = encodeURIComponent(String(item.slug || item.id || ''));
      itemUrl = catPattern ? catPattern.replace(':slug', target).replace(':id', target) : ('#' + target);
    } else if (type === 'members') {
      const targetUsername = encodeURIComponent(String(item.username || 'user'));
      const targetId = encodeURIComponent(String(item.id || ''));
      itemUrl = memPattern
        ? memPattern.replace(':username', targetUsername).replace(':id', targetId)
        : ('#' + targetUsername);
    } else {
      const target = encodeURIComponent(String(item.id || item.slug || ''));
      itemUrl = threadPattern ? threadPattern.replace(':id', target).replace(':slug', target) : ('#' + target);
    }
  }

  let icon = item.icon || defaultIcon;
  if (!icon.startsWith('fa-')) {
    icon = `fa-${icon}`;
  }

  return {
    title: item.title || item.name || item.username || '',
    url: itemUrl,
    icon: icon,
    category: item.category || defaultCategory,
    type: type,
  };
}
