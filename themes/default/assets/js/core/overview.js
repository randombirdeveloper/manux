import { setupTrack, updateTrackState, scrollNavStep, scrollTabIntoView, resizeObservers } from './overview/OverviewTrackNavigator.js';
import { storageGet, storageSet, setCollapsed, activateTab, tabFromKey } from './overview/OverviewTabManager.js';

export const initOverview = (scope = document) => {
  const roots = scope.matches && scope.matches('[data-overview-root]')
    ? [scope]
    : Array.from(scope.querySelectorAll('[data-overview-root]'));

  roots.forEach((root) => {
    const button = root.querySelector('[data-overview-collapse]');
    const storageKey = button?.dataset.collapseStorage;
    if (button && storageKey) setCollapsed(root, storageGet(storageKey) === 'collapsed');

    const tracks = root.querySelectorAll('[data-overview-track]');
    tracks.forEach(setupTrack);

    const selected = root.querySelector('[role="tab"][aria-selected="true"]') || root.querySelector('[role="tab"]');
    if (selected) {
      activateTab(selected, false, false);
      const nav = selected.closest('.overview-tabs-nav');
      if (nav) {
        scrollTabIntoView(nav, selected, false);
      }
    }
  });

  if (typeof document !== 'undefined' && document.fonts && document.fonts.ready) {
    document.fonts.ready.then(() => {
      scope.querySelectorAll?.('[data-overview-track]').forEach(updateTrackState);
    }).catch(() => {});
  }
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

  const navBtn = event.target.closest('[data-overview-nav]');
  if (navBtn) {
    const track = navBtn.closest('[data-overview-track]');
    if (track) {
      scrollNavStep(track, navBtn.dataset.overviewNav);
    }
    return;
  }

  const tab = event.target.closest('[data-overview-tabs] [role="tab"]');
  if (tab) activateTab(tab, false, true);
});

document.addEventListener('keydown', (event) => {
  const current = event.target.closest('[data-overview-tabs] [role="tab"]');
  if (!current) return;
  const tabs = Array.from(current.closest('[role="tablist"]')?.querySelectorAll('[role="tab"]') || []);
  const next = tabFromKey(tabs, current, event.key);
  if (!next) return;
  event.preventDefault();
  activateTab(next, true, true);
});

const PREVIEW_DELAY_MS = 1500;
const previewTimers = new WeakMap();

document.addEventListener('mouseover', (event) => {
  const item = event.target instanceof Element ? event.target.closest('[data-overview-preview-item]') : null;
  if (!item) return;
  if (event.relatedTarget instanceof Node && item.contains(event.relatedTarget)) return;

  clearTimeout(previewTimers.get(item));
  previewTimers.set(
    item,
    setTimeout(() => {
      item.classList.add('is-preview-open');
    }, PREVIEW_DELAY_MS)
  );
});

document.addEventListener('mouseout', (event) => {
  const item = event.target instanceof Element ? event.target.closest('[data-overview-preview-item]') : null;
  if (!item) return;
  if (event.relatedTarget instanceof Node && item.contains(event.relatedTarget)) return;

  clearTimeout(previewTimers.get(item));
  previewTimers.delete(item);
  item.classList.remove('is-preview-open');
});

document.addEventListener('htmx:afterSwap', (event) => {
  initOverview(event.target instanceof Element ? event.target : document);
});

document.addEventListener('htmx:beforeCleanupElement', (event) => {
  const element = event.target;
  if (!(element instanceof Element)) return;
  const tracks = element.matches('[data-overview-track]') ? [element] : Array.from(element.querySelectorAll('[data-overview-track]'));
  tracks.forEach((track) => {
    const observer = resizeObservers.get(track);
    if (observer) {
      observer.disconnect();
      resizeObservers.delete(track);
    }
  });
});
