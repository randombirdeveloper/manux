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

const isReducedMotion = () => {
  return typeof window !== 'undefined' && window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
};

const updateTrackState = (track) => {
  if (!track) return;
  const nav = track.querySelector('.overview-tabs-nav');
  if (!nav) return;

  const tabs = Array.from(nav.querySelectorAll('[role="tab"]'));
  const totalTabs = tabs.length;
  if (!totalTabs) return;

  const trackRect = track.getBoundingClientRect ? track.getBoundingClientRect() : null;
  const trackWidth = trackRect && trackRect.width > 0 ? trackRect.width : (track.clientWidth || nav.clientWidth);
  const isNarrow = trackWidth > 0 && trackWidth < 640;
  const minTabWidth = isNarrow ? 120 : 160;
  const gap = 8;
  const arrowsAndGapsWidth = 104;

  const allTabsFitWidth = totalTabs * minTabWidth + (totalTabs - 1) * gap;
  const scrollWidth = nav.scrollWidth;
  const clientWidth = nav.clientWidth;
  const hasOverflow = (trackWidth > 0 && totalTabs > 1 && trackWidth < allTabsFitWidth) || (scrollWidth > clientWidth + 2);

  track.classList.toggle('overview-tabs-track--has-overflow', hasOverflow);
  track.classList.add('is-initialized');

  const prevBtn = track.querySelector('[data-overview-nav="prev"]');
  const nextBtn = track.querySelector('[data-overview-nav="next"]');

  if (!hasOverflow) {
    track.style.removeProperty('--overview-tab-width');
    track._visibleCount = totalTabs;
    track._tabWidth = 0;
    if (prevBtn) prevBtn.disabled = true;
    if (nextBtn) nextBtn.disabled = true;
    track.classList.remove('overview-tabs-track--can-scroll-left', 'overview-tabs-track--can-scroll-right');
    return;
  }

  const baseAvailable = trackWidth > 0 ? trackWidth - arrowsAndGapsWidth : clientWidth;
  const availableWidth = Math.max(minTabWidth, baseAvailable);
  const visibleCount = Math.max(1, Math.min(totalTabs, Math.floor((availableWidth + gap) / (minTabWidth + gap))));
  const tabWidth = Math.floor((availableWidth - (visibleCount - 1) * gap) / visibleCount);

  track._visibleCount = visibleCount;
  track._tabWidth = tabWidth;
  track.style.setProperty('--overview-tab-width', tabWidth + 'px');

  const finalScrollWidth = nav.scrollWidth;
  const finalClientWidth = nav.clientWidth;
  const scrollLeft = nav.scrollLeft;
  const maxScroll = Math.max(0, finalScrollWidth - finalClientWidth);

  const canScrollLeft = scrollLeft > 2;
  const canScrollRight = scrollLeft < maxScroll - 2;

  if (prevBtn) prevBtn.disabled = !canScrollLeft;
  if (nextBtn) nextBtn.disabled = !canScrollRight;

  track.classList.toggle('overview-tabs-track--can-scroll-left', canScrollLeft);
  track.classList.toggle('overview-tabs-track--can-scroll-right', canScrollRight);
};

const scrollTabIntoView = (nav, tab, smooth = true) => {
  if (!nav || !tab) return;
  const navRect = nav.getBoundingClientRect();
  const tabRect = tab.getBoundingClientRect();
  const behavior = smooth && !isReducedMotion() ? 'smooth' : 'auto';

  if (tabRect.left < navRect.left) {
    const diff = navRect.left - tabRect.left;
    nav.scrollTo({ left: Math.max(0, nav.scrollLeft - diff), behavior });
  } else if (tabRect.right > navRect.right) {
    const diff = tabRect.right - navRect.right;
    nav.scrollTo({ left: nav.scrollLeft + diff, behavior });
  }
};

const getTabOffset = (nav, tab, tabs) => {
  if (typeof tab.offsetLeft === 'number' && tab.offsetLeft > 0) {
    return tab.offsetLeft;
  }
  const navRect = nav.getBoundingClientRect ? nav.getBoundingClientRect() : { left: 0 };
  const tabRect = tab.getBoundingClientRect ? tab.getBoundingClientRect() : { left: 0, width: 0 };
  const rectDiff = tabRect.left - navRect.left + nav.scrollLeft;
  if (rectDiff > 0) {
    return rectDiff;
  }
  const index = tabs ? tabs.indexOf(tab) : 0;
  const firstTabWidth = tabs && tabs[0]?.getBoundingClientRect ? tabs[0].getBoundingClientRect().width : 0;
  if (firstTabWidth > 0 && index > 0) {
    return index * (firstTabWidth + 8);
  }
  const estimatedTabWidth = Math.max(120, Math.floor(nav.clientWidth / 3));
  return index * estimatedTabWidth;
};

const scrollNavStep = (track, direction) => {
  const nav = track.querySelector('.overview-tabs-nav');
  if (!nav) return;

  const tabs = Array.from(nav.querySelectorAll('[role="tab"]'));
  if (!tabs.length) return;

  const maxScroll = Math.max(0, nav.scrollWidth - nav.clientWidth);
  if (maxScroll <= 0) return;

  const trackWidth = nav.clientWidth;
  const currentScroll = typeof track._targetScroll === 'number' && Math.abs(track._targetScroll - nav.scrollLeft) <= trackWidth * 2
    ? track._targetScroll
    : nav.scrollLeft;

  let targetScroll = currentScroll;

  if (direction === 'next') {
    const nextGroupTab = tabs.find((tab) => {
      const offset = getTabOffset(nav, tab, tabs);
      return offset >= currentScroll + trackWidth - 8;
    });

    if (nextGroupTab) {
      targetScroll = Math.min(maxScroll, getTabOffset(nav, nextGroupTab, tabs));
    } else {
      targetScroll = maxScroll;
    }
  } else {
    const reversed = [...tabs].reverse();
    const prevGroupTab = reversed.find((tab) => {
      const offset = getTabOffset(nav, tab, tabs);
      return offset <= currentScroll - trackWidth + 8;
    });

    if (prevGroupTab) {
      targetScroll = Math.max(0, getTabOffset(nav, prevGroupTab, tabs));
    } else {
      targetScroll = Math.max(0, currentScroll - trackWidth);
      const alignedTab = tabs.find((tab) => {
        const offset = getTabOffset(nav, tab, tabs);
        return Math.abs(offset - targetScroll) <= 24;
      });
      if (alignedTab) {
        targetScroll = Math.max(0, getTabOffset(nav, alignedTab, tabs));
      }
    }
  }

  targetScroll = Math.max(0, Math.min(maxScroll, targetScroll));
  track._targetScroll = targetScroll;

  const behavior = isReducedMotion() ? 'auto' : 'smooth';
  nav.scrollTo({ left: targetScroll, behavior });
};

const syncAutoRefresh = (root, activeTabKey, activePaneId) => {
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

const setCollapsed = (root, collapsed) => {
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

const activateTab = (button, moveFocus = false, shouldScroll = true) => {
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

const tabFromKey = (tabs, current, key) => {
  const index = tabs.indexOf(current);
  if (key === 'Home') return tabs[0];
  if (key === 'End') return tabs[tabs.length - 1];
  if (key === 'ArrowRight') return tabs[(index + 1) % tabs.length];
  if (key === 'ArrowLeft') return tabs[(index - 1 + tabs.length) % tabs.length];
  return null;
};

const resizeObservers = new WeakMap();

const setupTrack = (track) => {
  if (!track || track.dataset.overviewInitialized === 'true') return;
  track.dataset.overviewInitialized = 'true';

  const nav = track.querySelector('.overview-tabs-nav');
  if (nav) {
    let scrollTimeout;
    nav.addEventListener('scroll', () => {
      if (scrollTimeout) cancelAnimationFrame(scrollTimeout);
      scrollTimeout = requestAnimationFrame(() => {
        if (typeof track._targetScroll === 'number' && Math.abs(nav.scrollLeft - track._targetScroll) <= 2) {
          delete track._targetScroll;
        }
        updateTrackState(track);
      });
    }, { passive: true });
  }

  if (typeof ResizeObserver !== 'undefined') {
    const observer = new ResizeObserver((entries) => {
      for (const entry of entries) {
        if (entry.contentRect.width > 0) {
          updateTrackState(track);
        }
      }
    });
    observer.observe(track);
    resizeObservers.set(track, observer);
  }

  updateTrackState(track);
};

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
