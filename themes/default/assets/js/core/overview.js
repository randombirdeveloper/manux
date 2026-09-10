const storageGet = (key) => {
  try {
    return window.localStorage.getItem(key);
  } catch (error) {
    console.warn(error);
    return null;
  }
};

const storageSet = (key, value) => {
  try {
    window.localStorage.setItem(key, value);
  } catch (error) {
    console.warn(error);
  }
};

const setCollapsed = (root, collapsed) => {
  const button = root.querySelector('[data-overview-collapse]');
  if (!button) return;
  const body = document.getElementById(button.getAttribute('aria-controls') || '');
  if (!body) return;
  body.hidden = collapsed;
  body.classList.toggle('hidden', collapsed);
  button.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
  root.classList.toggle('overview-shell--collapsed', collapsed);
};

const activateTab = (button, moveFocus = false) => {
  const tabs = button.closest('[data-overview-tabs]');
  if (!tabs) return;

  tabs.querySelectorAll('[role="tab"]').forEach((tab) => {
    const selected = tab === button;
    tab.setAttribute('aria-selected', selected ? 'true' : 'false');
    tab.tabIndex = selected ? 0 : -1;
    tab.classList.toggle('overview-tab-btn--active', selected);
    const panel = document.getElementById(tab.getAttribute('aria-controls') || '');
    if (panel) panel.hidden = !selected;
  });

  if (moveFocus) {
    button.focus({ preventScroll: true });
  }
};

const tabFromKey = (tabs, current, key) => {
  const index = tabs.indexOf(current);
  if (key === 'Home') return tabs[0];
  if (key === 'End') return tabs[tabs.length - 1];
  if (key === 'ArrowRight') return tabs[(index + 1) % tabs.length];
  if (key === 'ArrowLeft') return tabs[(index - 1 + tabs.length) % tabs.length];
  return null;
};

export const initOverview = (scope = document) => {
  scope.querySelectorAll('[data-overview-root]').forEach((root) => {
    const button = root.querySelector('[data-overview-collapse]');
    const storageKey = button?.dataset.collapseStorage;
    if (button && storageKey) setCollapsed(root, storageGet(storageKey) === 'collapsed');

    const selected = root.querySelector('[role="tab"][aria-selected="true"]');
    if (selected) activateTab(selected);
  });
};

document.addEventListener('click', (event) => {
  const collapse = event.target.closest('[data-overview-collapse]');
  if (collapse) {
    const root = collapse.closest('[data-overview-root]');
    if (!root) return;
    const collapsed = collapse.getAttribute('aria-expanded') === 'true';
    setCollapsed(root, collapsed);
    if (collapse.dataset.collapseStorage) storageSet(collapse.dataset.collapseStorage, collapsed ? 'collapsed' : 'expanded');
    return;
  }

  const tab = event.target.closest('[data-overview-tabs] [role="tab"]');
  if (tab) activateTab(tab);
});

document.addEventListener('keydown', (event) => {
  const current = event.target.closest('[data-overview-tabs] [role="tab"]');
  if (!current) return;
  const tabs = Array.from(current.closest('[role="tablist"]')?.querySelectorAll('[role="tab"]') || []);
  const next = tabFromKey(tabs, current, event.key);
  if (!next) return;
  event.preventDefault();
  activateTab(next, true);
});

document.addEventListener('htmx:afterSwap', (event) => {
  initOverview(event.target instanceof Element ? event.target : document);
});
