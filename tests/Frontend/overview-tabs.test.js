import { describe, it, expect, beforeEach, beforeAll, vi } from 'vitest';
import { initOverview } from '../../themes/default/assets/js/core/overview.js';
import { routePath } from './routes.js';

describe('overview-tabs', () => {
    const storageStore = new Map();
    const mockStorage = {
        getItem: vi.fn((key) => (storageStore.has(key) ? storageStore.get(key) : null)),
        setItem: vi.fn((key, value) => { storageStore.set(key, String(value)); }),
        removeItem: vi.fn((key) => { storageStore.delete(key); }),
        clear: vi.fn(() => { storageStore.clear(); }),
    };

    beforeAll(() => {
        Object.defineProperty(window, 'localStorage', { value: mockStorage, configurable: true, writable: true });
        Object.defineProperty(global, 'localStorage', { value: mockStorage, configurable: true, writable: true });
    });

    function setupOverviewDom() {
        document.body.innerHTML = `
            <section class="overview-shell" id="overview-test" data-overview-root hx-get="${routePath('forum_overview.fragment')}?tab=recent_topics" hx-trigger="every 30s" hx-target="#overview-test-panel-recent_topics" hx-swap="innerHTML">
                <div class="overview-header">
                    <h2>Overview</h2>
                    <button type="button" class="overview-collapse" data-overview-collapse aria-expanded="true" aria-controls="overview-test-body" data-collapse-storage="overview:default:test:collapsed">
                        <i class="fa-solid fa-chevron-up"></i>
                    </button>
                </div>
                <div class="overview-body" id="overview-test-body">
                    <div class="overview-tabs-wrapper" data-overview-tabs>
                        <div class="overview-tabs-track" data-overview-track>
                            <button type="button" class="overview-tabs-nav-btn overview-tabs-nav-btn--prev" data-overview-nav="prev" aria-label="Previous" disabled>
                                <i class="fa-solid fa-chevron-left"></i>
                            </button>
                            <div class="overview-tabs-nav" role="tablist">
                                <button type="button" id="overview-test-tab-recent_topics" class="overview-tab-btn overview-tab-btn--active" role="tab" aria-selected="true" aria-controls="overview-test-panel-recent_topics" tabindex="0" data-tab-target="overview-test-panel-recent_topics" data-tab-key="recent_topics">
                                    <i class="fa-solid fa-clock"></i>
                                    <span>Recent Topics</span>
                                </button>
                                <button type="button" id="overview-test-tab-active_topics" class="overview-tab-btn" role="tab" aria-selected="false" aria-controls="overview-test-panel-active_topics" tabindex="-1" data-tab-target="overview-test-panel-active_topics" data-tab-key="active_topics">
                                    <i class="fa-solid fa-fire"></i>
                                    <span>Active Topics</span>
                                </button>
                                <button type="button" id="overview-test-tab-recent_replies" class="overview-tab-btn" role="tab" aria-selected="false" aria-controls="overview-test-panel-recent_replies" tabindex="-1" data-tab-target="overview-test-panel-recent_replies" data-tab-key="recent_replies">
                                    <i class="fa-solid fa-reply"></i>
                                    <span>Recent Replies</span>
                                </button>
                                <button type="button" id="overview-test-tab-most_viewed" class="overview-tab-btn" role="tab" aria-selected="false" aria-controls="overview-test-panel-most_viewed" tabindex="-1" data-tab-target="overview-test-panel-most_viewed" data-tab-key="most_viewed">
                                    <i class="fa-solid fa-eye"></i>
                                    <span>Most Viewed</span>
                                </button>
                            </div>
                            <button type="button" class="overview-tabs-nav-btn overview-tabs-nav-btn--next" data-overview-nav="next" aria-label="Next">
                                <i class="fa-solid fa-chevron-right"></i>
                            </button>
                        </div>
                        <div class="overview-tab-panes">
                            <div id="overview-test-panel-recent_topics" class="overview-tab-pane" role="tabpanel" aria-labelledby="overview-test-tab-recent_topics">Panel Recent</div>
                            <div id="overview-test-panel-active_topics" class="overview-tab-pane" role="tabpanel" aria-labelledby="overview-test-tab-active_topics" hidden>Panel Active</div>
                            <div id="overview-test-panel-recent_replies" class="overview-tab-pane" role="tabpanel" aria-labelledby="overview-test-panel-recent_replies" hidden>Panel Replies</div>
                            <div id="overview-test-panel-most_viewed" class="overview-tab-pane" role="tabpanel" aria-labelledby="overview-test-tab-most_viewed" hidden>Panel Viewed</div>
                        </div>
                    </div>
                </div>
            </section>
        `;
    }

    beforeEach(() => {
        document.body.innerHTML = '';
        storageStore.clear();
        setupOverviewDom();
    });

    it('initializes track and sets button states based on scroll', () => {
        const track = document.querySelector('[data-overview-track]');
        const nav = track.querySelector('.overview-tabs-nav');
        Object.defineProperty(nav, 'clientWidth', { configurable: true, value: 300 });
        Object.defineProperty(nav, 'scrollWidth', { configurable: true, value: 600 });
        Object.defineProperty(nav, 'scrollLeft', { configurable: true, writable: true, value: 0 });

        initOverview();

        expect(track.classList.contains('is-initialized')).toBe(true);
        expect(track.classList.contains('overview-tabs-track--has-overflow')).toBe(true);

        const prevBtn = track.querySelector('[data-overview-nav="prev"]');
        const nextBtn = track.querySelector('[data-overview-nav="next"]');
        expect(prevBtn.disabled).toBe(true);
        expect(nextBtn.disabled).toBe(false);
    });

    it('calculates visible tabs and tab width custom property dynamically', () => {
        const track = document.querySelector('[data-overview-track]');
        const nav = track.querySelector('.overview-tabs-nav');
        Object.defineProperty(track, 'clientWidth', { configurable: true, value: 500 });
        Object.defineProperty(nav, 'clientWidth', { configurable: true, value: 396 });
        Object.defineProperty(nav, 'scrollWidth', { configurable: true, value: 800 });

        initOverview();

        expect(track.classList.contains('overview-tabs-track--has-overflow')).toBe(true);
        expect(track.style.getPropertyValue('--overview-tab-width')).toBe('126px');
        expect(track._visibleCount).toBe(3);
    });

    it('hides arrows and removes tab width when all tabs fit', () => {
        const track = document.querySelector('[data-overview-track]');
        const nav = track.querySelector('.overview-tabs-nav');
        Object.defineProperty(track, 'clientWidth', { configurable: true, value: 1200 });
        Object.defineProperty(nav, 'clientWidth', { configurable: true, value: 1200 });
        Object.defineProperty(nav, 'scrollWidth', { configurable: true, value: 700 });

        initOverview();

        expect(track.classList.contains('overview-tabs-track--has-overflow')).toBe(false);
        expect(track.style.getPropertyValue('--overview-tab-width')).toBe('');
        expect(track._visibleCount).toBe(4);
    });

    it('switches tab on click, reveals panel, and synchronizes auto-refresh url', () => {
        initOverview();

        const activeTabBtn = document.getElementById('overview-test-tab-active_topics');
        activeTabBtn.click();

        expect(activeTabBtn.getAttribute('aria-selected')).toBe('true');
        expect(activeTabBtn.tabIndex).toBe(0);
        expect(activeTabBtn.classList.contains('overview-tab-btn--active')).toBe(true);

        const firstTab = document.getElementById('overview-test-tab-recent_topics');
        expect(firstTab.getAttribute('aria-selected')).toBe('false');
        expect(firstTab.tabIndex).toBe(-1);

        const firstPanel = document.getElementById('overview-test-panel-recent_topics');
        const activePanel = document.getElementById('overview-test-panel-active_topics');
        expect(firstPanel.hidden).toBe(true);
        expect(activePanel.hidden).toBe(false);

        const root = document.querySelector('[data-overview-root]');
        expect(root.getAttribute('hx-get')).toContain('tab=active_topics');
        expect(root.getAttribute('hx-target')).toBe('#overview-test-panel-active_topics');
    });

    it('navigates track with next and prev buttons without changing active tab', () => {
        const track = document.querySelector('[data-overview-track]');
        const nav = track.querySelector('.overview-tabs-nav');
        Object.defineProperty(nav, 'clientWidth', { configurable: true, value: 300 });
        Object.defineProperty(nav, 'scrollWidth', { configurable: true, value: 600 });
        Object.defineProperty(nav, 'scrollLeft', { configurable: true, writable: true, value: 0 });

        const tabs = nav.querySelectorAll('[role="tab"]');
        tabs.forEach((tab, i) => {
            Object.defineProperty(tab, 'offsetLeft', { configurable: true, value: i * 150 });
        });

        nav.scrollTo = vi.fn();

        initOverview();

        const nextBtn = track.querySelector('[data-overview-nav="next"]');
        nextBtn.click();

        expect(nav.scrollTo).toHaveBeenCalledWith(expect.objectContaining({ left: 300 }));

        const firstTab = document.getElementById('overview-test-tab-recent_topics');
        expect(firstTab.getAttribute('aria-selected')).toBe('true');
    });

    it('navigates backwards with prev button towards group start', () => {
        const track = document.querySelector('[data-overview-track]');
        const nav = track.querySelector('.overview-tabs-nav');
        Object.defineProperty(nav, 'clientWidth', { configurable: true, value: 300 });
        Object.defineProperty(nav, 'scrollWidth', { configurable: true, value: 600 });
        Object.defineProperty(nav, 'scrollLeft', { configurable: true, writable: true, value: 300 });

        const tabs = nav.querySelectorAll('[role="tab"]');
        tabs.forEach((tab, i) => {
            Object.defineProperty(tab, 'offsetLeft', { configurable: true, value: i * 150 });
        });

        nav.scrollTo = vi.fn();

        initOverview();

        const prevBtn = track.querySelector('[data-overview-nav="prev"]');
        prevBtn.click();

        expect(nav.scrollTo).toHaveBeenCalledWith(expect.objectContaining({ left: 0 }));
    });

    it('uses behavior auto when prefers-reduced-motion matches', () => {
        window.matchMedia = vi.fn().mockImplementation((query) => ({
            matches: query.includes('prefers-reduced-motion'),
            media: query,
            onchange: null,
            addListener: vi.fn(),
            removeListener: vi.fn(),
            addEventListener: vi.fn(),
            removeEventListener: vi.fn(),
            dispatchEvent: vi.fn(),
        }));

        const track = document.querySelector('[data-overview-track]');
        const nav = track.querySelector('.overview-tabs-nav');
        Object.defineProperty(nav, 'clientWidth', { configurable: true, value: 300 });
        Object.defineProperty(nav, 'scrollWidth', { configurable: true, value: 600 });
        Object.defineProperty(nav, 'scrollLeft', { configurable: true, writable: true, value: 0 });

        nav.scrollTo = vi.fn();

        initOverview();

        const nextBtn = track.querySelector('[data-overview-nav="next"]');
        nextBtn.click();

        expect(nav.scrollTo).toHaveBeenCalledWith(expect.objectContaining({ behavior: 'auto' }));
    });

    it('manages two independent overview instances without cross contamination', () => {
        const secondInstance = document.createElement('section');
        secondInstance.className = 'overview-shell';
        secondInstance.id = 'overview-second';
        secondInstance.setAttribute('data-overview-root', '');
        secondInstance.innerHTML = `
            <div class="overview-tabs-wrapper" data-overview-tabs>
                <div class="overview-tabs-track" data-overview-track>
                    <button type="button" class="overview-tabs-nav-btn" data-overview-nav="prev" disabled></button>
                    <div class="overview-tabs-nav" role="tablist">
                        <button type="button" id="overview-second-tab-alpha" class="overview-tab-btn overview-tab-btn--active" role="tab" aria-selected="true" aria-controls="overview-second-panel-alpha" tabindex="0" data-tab-key="alpha">Alpha</button>
                        <button type="button" id="overview-second-tab-beta" class="overview-tab-btn" role="tab" aria-selected="false" aria-controls="overview-second-panel-beta" tabindex="-1" data-tab-key="beta">Beta</button>
                    </div>
                    <button type="button" class="overview-tabs-nav-btn" data-overview-nav="next"></button>
                </div>
                <div class="overview-tab-panes">
                    <div id="overview-second-panel-alpha" class="overview-tab-pane" role="tabpanel">Panel Alpha</div>
                    <div id="overview-second-panel-beta" class="overview-tab-pane" role="tabpanel" hidden>Panel Beta</div>
                </div>
            </div>
        `;
        document.body.appendChild(secondInstance);

        initOverview();

        const secondBetaBtn = document.getElementById('overview-second-tab-beta');
        secondBetaBtn.click();

        expect(secondBetaBtn.getAttribute('aria-selected')).toBe('true');
        expect(document.getElementById('overview-second-panel-beta').hidden).toBe(false);

        const firstInitialTab = document.getElementById('overview-test-tab-recent_topics');
        expect(firstInitialTab.getAttribute('aria-selected')).toBe('true');
        expect(document.getElementById('overview-test-panel-recent_topics').hidden).toBe(false);
    });

    it('toggles collapse, preserves storage, and pauses/resumes auto-refresh', () => {
        initOverview();

        const collapseBtn = document.querySelector('[data-overview-collapse]');
        const root = document.querySelector('[data-overview-root]');
        const body = document.getElementById('overview-test-body');

        collapseBtn.click();
        expect(collapseBtn.getAttribute('aria-expanded')).toBe('false');
        expect(body.hidden).toBe(true);
        expect(root.classList.contains('overview-shell--collapsed')).toBe(true);
        expect(root.hasAttribute('hx-get')).toBe(false);
        expect(root.dataset.hxGet).toContain('tab=recent_topics');
        expect(storageStore.get('overview:default:test:collapsed')).toBe('collapsed');

        collapseBtn.click();
        expect(collapseBtn.getAttribute('aria-expanded')).toBe('true');
        expect(body.hidden).toBe(false);
        expect(root.hasAttribute('hx-get')).toBe(true);
        expect(storageStore.get('overview:default:test:collapsed')).toBe('expanded');
    });

    it('handles keyboard navigation with arrow keys and home/end', () => {
        initOverview();

        const firstTab = document.getElementById('overview-test-tab-recent_topics');
        firstTab.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowRight', bubbles: true }));

        const secondTab = document.getElementById('overview-test-tab-active_topics');
        expect(secondTab.getAttribute('aria-selected')).toBe('true');
        expect(firstTab.getAttribute('aria-selected')).toBe('false');

        secondTab.dispatchEvent(new KeyboardEvent('keydown', { key: 'End', bubbles: true }));
        const lastTab = document.getElementById('overview-test-tab-most_viewed');
        expect(lastTab.getAttribute('aria-selected')).toBe('true');

        lastTab.dispatchEvent(new KeyboardEvent('keydown', { key: 'Home', bubbles: true }));
        expect(firstTab.getAttribute('aria-selected')).toBe('true');
    });

    it('opens topic preview only after 1.5s hover and closes on mouseout', () => {
        vi.useFakeTimers();
        try {
            const pane = document.getElementById('overview-test-panel-recent_topics');
            pane.innerHTML = `
                <div class="overview-item" data-overview-preview-item>
                    <p class="overview-item__excerpt overview-item__excerpt--preview">Preview text</p>
                </div>
            `;
            const item = pane.querySelector('[data-overview-preview-item]');

            item.dispatchEvent(new MouseEvent('mouseover', { bubbles: true }));
            vi.advanceTimersByTime(1000);
            expect(item.classList.contains('is-preview-open')).toBe(false);

            vi.advanceTimersByTime(500);
            expect(item.classList.contains('is-preview-open')).toBe(true);

            item.dispatchEvent(new MouseEvent('mouseout', { bubbles: true, relatedTarget: document.body }));
            expect(item.classList.contains('is-preview-open')).toBe(false);
        } finally {
            vi.useRealTimers();
        }
    });
});
