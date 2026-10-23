export const isReducedMotion = () => {
  return typeof window !== 'undefined' && window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
};

export const resizeObservers = new WeakMap();

export const updateTrackState = (track) => {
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

export const scrollTabIntoView = (nav, tab, smooth = true) => {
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

export const getTabOffset = (nav, tab, tabs) => {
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

export const scrollNavStep = (track, direction) => {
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

export const setupTrack = (track) => {
  if (!track || track.__overviewInitialized) return;
  track.__overviewInitialized = true;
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
