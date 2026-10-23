function isReducedMotion() {
  return typeof window !== 'undefined' && window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

export function updateProfileTabsTrackState(track) {
  if (!track) return;
  const nav = track.querySelector('.profile-tabs-nav, .tabs-nav');
  if (!nav) return;

  const tabs = Array.from(nav.querySelectorAll('.tab-item, .tab-link'));
  if (!tabs.length) return;

  const scrollWidth = nav.scrollWidth;
  const clientWidth = nav.clientWidth;
  const hasOverflow = scrollWidth > clientWidth + 2;

  track.classList.toggle('profile-tabs-track--has-overflow', hasOverflow);
  track.classList.add('is-initialized');

  const prevBtn = track.querySelector('[data-profile-tabs-nav="prev"]');
  const nextBtn = track.querySelector('[data-profile-tabs-nav="next"]');

  if (!hasOverflow) {
    if (prevBtn) prevBtn.disabled = true;
    if (nextBtn) nextBtn.disabled = true;
    track.classList.remove('profile-tabs-track--can-scroll-left', 'profile-tabs-track--can-scroll-right');
    return;
  }

  const scrollLeft = nav.scrollLeft;
  const maxScroll = Math.max(0, scrollWidth - clientWidth);

  const canScrollLeft = scrollLeft > 2;
  const canScrollRight = scrollLeft < maxScroll - 2;

  if (prevBtn) prevBtn.disabled = !canScrollLeft;
  if (nextBtn) nextBtn.disabled = !canScrollRight;

  track.classList.toggle('profile-tabs-track--can-scroll-left', canScrollLeft);
  track.classList.toggle('profile-tabs-track--can-scroll-right', canScrollRight);
}

export function scrollProfileTabIntoView(nav, tab, smooth = true) {
  if (!nav || !tab) return;
  const navRect = typeof nav.getBoundingClientRect === 'function' ? nav.getBoundingClientRect() : { left: 0, right: 0 };
  const tabRect = typeof tab.getBoundingClientRect === 'function' ? tab.getBoundingClientRect() : { left: 0, right: 0 };
  const behavior = smooth && !isReducedMotion() ? 'smooth' : 'auto';

  if (tabRect.left < navRect.left) {
    const diff = navRect.left - tabRect.left + 16;
    nav.scrollTo({ left: Math.max(0, nav.scrollLeft - diff), behavior });
  } else if (tabRect.right > navRect.right) {
    const diff = tabRect.right - navRect.right + 16;
    nav.scrollTo({ left: nav.scrollLeft + diff, behavior });
  }
}

export function scrollProfileTabsStep(track, direction) {
  const nav = track?.querySelector('.profile-tabs-nav, .tabs-nav');
  if (!nav) return;

  const tabs = Array.from(nav.querySelectorAll('.tab-item, .tab-link'));
  if (!tabs.length) return;

  const maxScroll = Math.max(0, nav.scrollWidth - nav.clientWidth);
  if (maxScroll <= 0) return;

  const stepSize = Math.max(120, Math.floor(nav.clientWidth * 0.75));
  let targetScroll = nav.scrollLeft;

  if (direction === 'next') {
    targetScroll = Math.min(maxScroll, nav.scrollLeft + stepSize);
  } else {
    targetScroll = Math.max(0, nav.scrollLeft - stepSize);
  }

  const behavior = isReducedMotion() ? 'auto' : 'smooth';
  nav.scrollTo({ left: targetScroll, behavior });
}

export function initProfileTabsScroller(root = document) {
  if (typeof document === 'undefined') return;
  const container = root || document;
  const tracks = container.querySelectorAll('.profile-tabs-track, [data-profile-tabs-track]');

  tracks.forEach((track) => {
    track.dataset.scrollerBound = '1';
    if (track.__scrollerBound) return;
    track.__scrollerBound = true;

    const nav = track.querySelector('.profile-tabs-nav, .tabs-nav');
    const prevBtn = track.querySelector('[data-profile-tabs-nav="prev"]');
    const nextBtn = track.querySelector('[data-profile-tabs-nav="next"]');

    if (prevBtn) {
      prevBtn.addEventListener('click', (e) => {
        e.preventDefault();
        scrollProfileTabsStep(track, 'prev');
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', (e) => {
        e.preventDefault();
        scrollProfileTabsStep(track, 'next');
      });
    }

    if (nav) {
      nav.addEventListener('scroll', () => {
        updateProfileTabsTrackState(track);
      }, { passive: true });
    }

    if (typeof ResizeObserver !== 'undefined') {
      const ro = new ResizeObserver(() => {
        updateProfileTabsTrackState(track);
      });
      ro.observe(track);
      if (nav) ro.observe(nav);
    } else if (typeof window !== 'undefined') {
      window.addEventListener('resize', () => {
        updateProfileTabsTrackState(track);
      });
    }

    updateProfileTabsTrackState(track);

    const activeTab = nav?.querySelector('.tab-link--active, [aria-selected="true"]');
    if (nav && activeTab) {
      if (typeof requestAnimationFrame === 'function') {
        requestAnimationFrame(() => {
          scrollProfileTabIntoView(nav, activeTab, false);
        });
      } else {
        scrollProfileTabIntoView(nav, activeTab, false);
      }
    }
  });
}
