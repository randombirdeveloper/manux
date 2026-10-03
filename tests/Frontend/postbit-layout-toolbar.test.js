import { describe, it, expect, beforeEach, beforeAll } from 'vitest';

describe('Postbit Layout Toolbar Integration', () => {
    let storageStore = new Map();

    beforeAll(() => {
        const mockStorage = {
            getItem: (key) => (storageStore.has(key) ? storageStore.get(key) : null),
            setItem: (key, value) => { storageStore.set(key, String(value)); },
            removeItem: (key) => { storageStore.delete(key); },
            clear: () => { storageStore.clear(); },
            key: (index) => Array.from(storageStore.keys())[index] || null,
            get length() {
                return storageStore.size;
            },
        };
        Object.defineProperty(window, 'localStorage', { value: mockStorage, configurable: true, writable: true });
        Object.defineProperty(global, 'localStorage', { value: mockStorage, configurable: true, writable: true });
    });

    beforeEach(async () => {
        window.__postbitLayoutLoaded = false;
        storageStore.clear();

        document.body.innerHTML = `
            <div class="thread-toolbar">
                <div class="thread-toolbar__layout-switch postbit-layout-switch" role="group" aria-label="Layout">
                    <button type="button"
                        class="thread-toolbar__layout-btn"
                        data-postbit-mode="horizontal"
                        aria-controls="thread-posts-flow"
                        aria-pressed="false"
                        title="Kompakt">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <button type="button"
                        class="thread-toolbar__layout-btn"
                        data-postbit-mode="vertical"
                        aria-controls="thread-posts-flow"
                        aria-pressed="true"
                        title="Yazar sütunu">
                        <i class="fa-solid fa-table-columns"></i>
                    </button>
                </div>
            </div>

            <div id="thread-posts-flow" data-postbit-list="true" data-orientation="vertical" data-preference-key="postbit_view_mode" data-user-override-allowed="true">
                <div class="postbit postbit--vertical" id="post-1">
                    <div class="postbit__body">Post 1 Content</div>
                </div>
                <div class="postbit postbit--vertical" id="post-2">
                    <div class="postbit__body">Post 2 Content</div>
                </div>
            </div>
        `;

        await import('../../themes/default/assets/js/postbit-layout.js');
    });

    it('switches to horizontal layout when toolbar horizontal button is clicked', () => {
        const hBtn = document.querySelector('[data-postbit-mode="horizontal"]');
        const vBtn = document.querySelector('[data-postbit-mode="vertical"]');
        const list = document.querySelector('[data-postbit-list]');
        const post1 = document.querySelector('#post-1');
        const post2 = document.querySelector('#post-2');

        hBtn.click();

        expect(list.dataset.orientation).toBe('horizontal');
        expect(post1.classList.contains('postbit--horizontal')).toBe(true);
        expect(post1.classList.contains('postbit--vertical')).toBe(false);
        expect(post2.classList.contains('postbit--horizontal')).toBe(true);
        expect(post2.classList.contains('postbit--vertical')).toBe(false);
        expect(hBtn.getAttribute('aria-pressed')).toBe('true');
        expect(vBtn.getAttribute('aria-pressed')).toBe('false');
        expect(window.localStorage.getItem('postbit_view_mode')).toBe('horizontal');
    });

    it('switches back to vertical layout when toolbar vertical button is clicked', () => {
        const hBtn = document.querySelector('[data-postbit-mode="horizontal"]');
        const vBtn = document.querySelector('[data-postbit-mode="vertical"]');
        const list = document.querySelector('[data-postbit-list]');
        const post1 = document.querySelector('#post-1');

        hBtn.click();
        expect(list.dataset.orientation).toBe('horizontal');

        vBtn.click();

        expect(list.dataset.orientation).toBe('vertical');
        expect(post1.classList.contains('postbit--vertical')).toBe(true);
        expect(post1.classList.contains('postbit--horizontal')).toBe(false);
        expect(hBtn.getAttribute('aria-pressed')).toBe('false');
        expect(vBtn.getAttribute('aria-pressed')).toBe('true');
        expect(window.localStorage.getItem('postbit_view_mode')).toBe('vertical');
    });

    it('syncs aria-pressed across multiple switcher instances', () => {
        const secondarySwitcher = document.createElement('div');
        secondarySwitcher.className = 'postbit-layout-switch';
        secondarySwitcher.innerHTML = `
            <button type="button" data-postbit-mode="horizontal" aria-controls="thread-posts-flow" aria-pressed="false"></button>
            <button type="button" data-postbit-mode="vertical" aria-controls="thread-posts-flow" aria-pressed="true"></button>
        `;
        document.body.appendChild(secondarySwitcher);

        const toolbarHBtn = document.querySelector('.thread-toolbar [data-postbit-mode="horizontal"]');
        const secondaryHBtn = secondarySwitcher.querySelector('[data-postbit-mode="horizontal"]');
        const secondaryVBtn = secondarySwitcher.querySelector('[data-postbit-mode="vertical"]');

        toolbarHBtn.click();

        expect(secondaryHBtn.getAttribute('aria-pressed')).toBe('true');
        expect(secondaryVBtn.getAttribute('aria-pressed')).toBe('false');
    });

    it('ignores clicks and hides switcher when user override is disabled by admin', () => {
        const list = document.querySelector('#thread-posts-flow');
        list.dataset.userOverrideAllowed = 'false';
        list.dataset.orientation = 'vertical';

        const switchEl = document.querySelector('.postbit-layout-switch');
        const hBtn = document.querySelector('[data-postbit-mode="horizontal"]');

        document.dispatchEvent(new Event('htmx:afterSwap'));
        expect(switchEl.hidden).toBe(true);

        hBtn.click();
        expect(list.dataset.orientation).toBe('vertical');
        expect(window.localStorage.getItem('postbit_view_mode')).toBeNull();
    });
});

