import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { initProfileVisitorsView, applyVisitorsView } from '../../themes/default/assets/js/pages/profile.js';

describe('Profile Visitors View Mode Tests', () => {
    let dom;
    let window;
    let document;

    const setupDom = () => {
        const html = `
            <!doctype html>
            <html>
            <body>
                <div class="profile-visitors-toolbar">
                    <div class="view-mode-switcher profile-visitors-view-switcher" data-visitors-switcher data-target="profile-visitors-container">
                        <button type="button" class="view-mode-btn is-active" data-visitors-view="grid" aria-pressed="true">Grid</button>
                        <button type="button" class="view-mode-btn" data-visitors-view="list" aria-pressed="false">List</button>
                    </div>
                </div>

                <div class="profile-user-grid profile-visitors-container" id="profile-visitors-container" data-view="grid">
                    <div class="profile-user-card profile-visitor-card">
                        <span class="profile-user-card__name">User1</span>
                        <span class="profile-user-card__date"><i class="fa-regular fa-clock"></i><span>25 Eyl 2026</span></span>
                        <div class="profile-visitor-card__meta-side"><span class="profile-visitor-card__badge">25 Eyl 2026</span></div>
                    </div>
                </div>
            </body>
            </html>
        `;

        const virtualConsole = new VirtualConsole();
        virtualConsole.sendTo(console, { omitJSDOMErrors: true });

        dom = new JSDOM(html, {
            url: 'https://forum.example.test/u/test_user',
            runScripts: 'dangerously',
            virtualConsole,
        });

        window = dom.window;
        document = window.document;
        globalThis.document = document;
        globalThis.window = window;
    };

    beforeEach(() => {
        setupDom();
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('switches between grid and list view mode on button click', () => {
        initProfileVisitorsView(document);

        const container = document.getElementById('profile-visitors-container');
        const listBtn = document.querySelector('[data-visitors-view="list"]');
        const gridBtn = document.querySelector('[data-visitors-view="grid"]');

        expect(container.dataset.view).toBe('grid');
        expect(container.classList.contains('profile-visitors-container--grid')).toBe(true);
        expect(gridBtn.getAttribute('aria-pressed')).toBe('true');

        listBtn.click();
        expect(container.dataset.view).toBe('list');
        expect(container.classList.contains('profile-visitors-container--list')).toBe(true);
        expect(listBtn.getAttribute('aria-pressed')).toBe('true');
        expect(gridBtn.getAttribute('aria-pressed')).toBe('false');

        gridBtn.click();
        expect(container.dataset.view).toBe('grid');
        expect(container.classList.contains('profile-visitors-container--grid')).toBe(true);
        expect(gridBtn.getAttribute('aria-pressed')).toBe('true');
        expect(listBtn.getAttribute('aria-pressed')).toBe('false');
    });

    it('applies visitors view directly via applyVisitorsView function', () => {
        const container = document.getElementById('profile-visitors-container');
        const switcher = document.querySelector('.profile-visitors-view-switcher');

        applyVisitorsView(container, switcher, 'list');
        expect(container.dataset.view).toBe('list');
        expect(container.classList.contains('profile-visitors-container--list')).toBe(true);

        applyVisitorsView(container, switcher, 'grid');
        expect(container.dataset.view).toBe('grid');
        expect(container.classList.contains('profile-visitors-container--grid')).toBe(true);
    });
});
