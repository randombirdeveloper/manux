import { updateTrackState, scrollTabIntoView } from './OverviewTrackNavigator.js';

export const storageGet = (key) => {
  try {
    return window.localStorage.getItem(key);
  } catch (error) {
    console.warn(error);
    return null;
  }
};

export const storageSet = (key, value) => {
  try {
    window.localStorage.setItem(key, value);
  } catch (error) {
    console.warn(error);
  }
};

export const syncAutoRefresh = (root, activeTabKey, activePaneId) => {
  if (!root || !activeTabKey || !activePaneId) return;
  const targetEl = root.querySelector('.overview-poller') || root;
  const currentUrl = targetEl.getAttribute('hx-get') || targetEl.dataset.hxGet;
  if (!currentUrl) return;

  try {
    const url = new URL(currentUrl, window.location.origin);
    url.searchParams.set('tab', activeTabKey);
    const targetUrl = url.pathname + url.search;

    if (targetEl.hasAttribute('hx-get')) {
      targetEl.setAttribute('hx-get', targetUrl);
      targetEl.setAttribute('hx-target', '#' + activePaneId);
      if (window.htmx) {
        window.htmx.process(targetEl);
      }
    } else if (targetEl.dataset.hxGet) {
      targetEl.dataset.hxGet = targetUrl;
    }
  } catch (error) {
    console.warn(error);
  }
};

export const setCollapsed = (root, collapsed) => {
  const button = root.querySelector('[data-overview-collapse]');
  if (!button) return;
  const body = document.getElementById(button.getAttribute('aria-controls') || '');
  if (!body) return;
  body.hidden = collapsed;
  body.classList.toggle('hidden', collapsed);
  button.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
  root.classList.toggle('overview-shell--collapsed', collapsed);

  const poller = root.querySelector('.overview-poller') || root;
  if (collapsed) {
    if (poller.hasAttribute('hx-get')) {
      poller.dataset.hxGet = poller.getAttribute('hx-get') || '';
      poller.removeAttribute('hx-get');
    }
  } else {
    if (poller.dataset.hxGet) {
      poller.setAttribute('hx-get', poller.dataset.hxGet);
      delete poller.dataset.hxGet;
      if (window.htmx) {
        window.htmx.process(poller);
      }
    }
    const track = root.querySelector('[data-overview-track]');
    if (track) {
      requestAnimationFrame(() => {
        updateTrackState(track);
        const selectedTab = track.querySelector('[role="tab"][aria-selected="true"]');
        const nav = track.querySelector('.overview-tabs-nav');
        if (selectedTab && nav) {
          scrollTabIntoView(nav, selectedTab, false);
        }
      });
    }
  }
};

export const activateTab = (button, moveFocus = false, shouldScroll = true) => {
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

  const root = button.closest('[data-overview-root]');
  const activeTabKey = button.dataset.tabKey;
  const activePaneId = button.getAttribute('aria-controls');
  if (root && activeTabKey && activePaneId) {
    syncAutoRefresh(root, activeTabKey, activePaneId);
  }

  const track = tabs.querySelector('[data-overview-track]');
  const nav = track?.querySelector('.overview-tabs-nav');
  if (nav && shouldScroll) {
    scrollTabIntoView(nav, button, true);
  }

  if (moveFocus) {
    button.focus({ preventScroll: true });
  }
};

export const tabFromKey = (tabs, current, key) => {
  const index = tabs.indexOf(current);
  if (key === 'Home') return tabs[0];
  if (key === 'End') return tabs[tabs.length - 1];
  if (key === 'ArrowRight') return tabs[(index + 1) % tabs.length];
  if (key === 'ArrowLeft') return tabs[(index - 1 + tabs.length) % tabs.length];
  return null;
};
