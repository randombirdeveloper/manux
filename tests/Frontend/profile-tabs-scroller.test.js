import { describe, it, expect, beforeEach, vi } from 'vitest';
import {
  initProfileTabsScroller,
  updateProfileTabsTrackState,
  scrollProfileTabIntoView,
  scrollProfileTabsStep
} from '../../themes/default/assets/js/components/profile-tabs-scroller.js';

describe('Profile Tabs Scroller', () => {
  let container;
  let track;
  let nav;
  let prevBtn;
  let nextBtn;

  beforeEach(() => {
    document.body.innerHTML = `
      <div class="tabs" data-profile-user-id="42">
        <div class="profile-tabs-track" id="profile-tabs-track" data-profile-tabs-track>
          <button type="button" class="profile-tabs-nav-btn profile-tabs-nav-btn--prev" data-profile-tabs-nav="prev" disabled>
            <i class="fa-solid fa-chevron-left"></i>
          </button>
          <ul class="tabs-nav profile-tabs-nav" id="profile-tabs-nav" role="tablist">
            <li class="tab-item"><button type="button" class="tab-link tab-link--active" data-tab="threads" role="tab">Threads</button></li>
            <li class="tab-item"><button type="button" class="tab-link" data-tab="posts" role="tab">Posts</button></li>
            <li class="tab-item"><button type="button" class="tab-link" data-tab="followers" role="tab">Followers</button></li>
            <li class="tab-item"><button type="button" class="tab-link" data-tab="friends" role="tab">Friends</button></li>
            <li class="tab-item"><button type="button" class="tab-link" data-tab="visitors" role="tab">Visitors</button></li>
            <li class="tab-item"><button type="button" class="tab-link" data-tab="about" role="tab">About</button></li>
          </ul>
          <button type="button" class="profile-tabs-nav-btn profile-tabs-nav-btn--next" data-profile-tabs-nav="next" disabled>
            <i class="fa-solid fa-chevron-right"></i>
          </button>
        </div>
      </div>
    `;

    container = document.querySelector('.tabs');
    track = container.querySelector('.profile-tabs-track');
    nav = track.querySelector('.profile-tabs-nav');
    prevBtn = track.querySelector('[data-profile-tabs-nav="prev"]');
    nextBtn = track.querySelector('[data-profile-tabs-nav="next"]');

    nav.scrollTo = vi.fn((opts) => {
      if (typeof opts === 'object' && typeof opts.left === 'number') {
        nav.scrollLeft = opts.left;
      }
    });
  });

  it('detects overflow and toggles classes and buttons', () => {
    Object.defineProperty(nav, 'scrollWidth', { configurable: true, value: 600 });
    Object.defineProperty(nav, 'clientWidth', { configurable: true, value: 300 });
    nav.scrollLeft = 0;

    updateProfileTabsTrackState(track);

    expect(track.classList.contains('profile-tabs-track--has-overflow')).toBe(true);
    expect(track.classList.contains('profile-tabs-track--can-scroll-right')).toBe(true);
    expect(track.classList.contains('profile-tabs-track--can-scroll-left')).toBe(false);
    expect(prevBtn.disabled).toBe(true);
    expect(nextBtn.disabled).toBe(false);

    nav.scrollLeft = 150;
    updateProfileTabsTrackState(track);
    expect(track.classList.contains('profile-tabs-track--can-scroll-left')).toBe(true);
    expect(track.classList.contains('profile-tabs-track--can-scroll-right')).toBe(true);
    expect(prevBtn.disabled).toBe(false);
    expect(nextBtn.disabled).toBe(false);

    nav.scrollLeft = 300;
    updateProfileTabsTrackState(track);
    expect(track.classList.contains('profile-tabs-track--can-scroll-right')).toBe(false);
    expect(nextBtn.disabled).toBe(true);
  });

  it('clears overflow classes when nav fits completely', () => {
    Object.defineProperty(nav, 'scrollWidth', { configurable: true, value: 300 });
    Object.defineProperty(nav, 'clientWidth', { configurable: true, value: 300 });

    updateProfileTabsTrackState(track);

    expect(track.classList.contains('profile-tabs-track--has-overflow')).toBe(false);
    expect(prevBtn.disabled).toBe(true);
    expect(nextBtn.disabled).toBe(true);
  });

  it('scrolls navigation in steps when next/prev buttons are clicked', () => {
    Object.defineProperty(nav, 'scrollWidth', { configurable: true, value: 600 });
    Object.defineProperty(nav, 'clientWidth', { configurable: true, value: 200 });
    nav.scrollLeft = 0;

    scrollProfileTabsStep(track, 'next');
    expect(nav.scrollTo).toHaveBeenCalled();
    expect(nav.scrollTo.mock.calls[0][0].left).toBeGreaterThan(0);

    nav.scrollLeft = 300;
    scrollProfileTabsStep(track, 'prev');
    expect(nav.scrollTo.mock.calls[1][0].left).toBeLessThan(300);
  });

  it('scrolls tab into view when out of bounds', () => {
    nav.getBoundingClientRect = () => ({ left: 100, right: 400 });
    const tab = nav.querySelector('[data-tab="visitors"]');
    tab.getBoundingClientRect = () => ({ left: 450, right: 520 });

    scrollProfileTabIntoView(nav, tab, false);
    expect(nav.scrollTo).toHaveBeenCalled();
  });

  it('initializes scroller and binds click handlers properly', () => {
    Object.defineProperty(nav, 'scrollWidth', { configurable: true, value: 600 });
    Object.defineProperty(nav, 'clientWidth', { configurable: true, value: 300 });

    initProfileTabsScroller(container);

    expect(track.dataset.scrollerBound).toBe('1');
    nextBtn.click();
    expect(nav.scrollTo).toHaveBeenCalled();
  });
});
