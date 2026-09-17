import { describe, it, expect, beforeEach } from 'vitest';
import fs from 'fs';
import path from 'path';
import { routePath } from './routes.js';

describe('mobile-bottom-bar', () => {
    function loadScript() {
        const scriptContent = fs.readFileSync(
            path.resolve(__dirname, '../../themes/default/assets/js/mobile-bottom-bar.js'),
            'utf-8'
        );
        new Function(scriptContent)();
    }

    function setupBottomBarDom() {
        document.body.innerHTML = `
            <main id="main-content" data-navigation='{"home":true}' data-nav-home="true"></main>
            <nav class="mobile-bottom-bar" data-mobile-bottom-bar>
                <a href="${routePath('forum.index')}" class="mobile-bottom-bar-item" data-nav-target="home">
                    <i class="fa-solid fa-house"></i>
                    <span>Home</span>
                </a>
                <a href="${routePath('search.results')}" class="mobile-bottom-bar-item" data-nav-target="search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <span>Search</span>
                </a>
                <a href="${routePath('threads.create')}" class="mobile-bottom-bar-fab" data-nav-target="create" data-url-create="${routePath('threads.create')}" data-label-create="New Discussion" data-label-reply="Reply">
                    <i class="fa-solid fa-plus"></i>
                </a>
                <a href="${routePath('notifications.index')}" class="mobile-bottom-bar-item" data-nav-target="notifications">
                    <i class="fa-solid fa-bell"></i>
                    <span>Notifications</span>
                </a>
                <a href="${routePath('user.profile', { username: 'me' })}" class="mobile-bottom-bar-item" data-nav-target="profile">
                    <i class="fa-solid fa-user"></i>
                    <span>Profile</span>
                </a>
            </nav>
        `;
    }

    function setMainContentNavigation(nav = {}) {
        const main = document.getElementById('main-content');
        if (!main) return;
        main.setAttribute('data-navigation', JSON.stringify(nav));
        ['home', 'search', 'create', 'notifications', 'profile', 'thread'].forEach((key) => {
            if (nav[key]) {
                main.setAttribute(`data-nav-${key}`, 'true');
            } else {
                main.removeAttribute(`data-nav-${key}`);
            }
        });
    }

    beforeEach(() => {
        document.head.innerHTML = '';
        document.body.innerHTML = '';
        window.history.replaceState({}, '', '/');
        setupBottomBarDom();
    });

    it('activates home navigation item when main-content has home=true', () => {
        setMainContentNavigation({ home: true });
        loadScript();

        const homeItem = document.querySelector('[data-nav-target="home"]');
        const searchItem = document.querySelector('[data-nav-target="search"]');

        expect(homeItem?.classList.contains('active')).toBe(true);
        expect(homeItem?.getAttribute('aria-current')).toBe('page');
        expect(searchItem?.classList.contains('active')).toBe(false);
        expect(searchItem?.getAttribute('aria-current')).toBeNull();
    });

    it('keeps home active on thread page and configures reply fab without aria-current', () => {
        setMainContentNavigation({ home: true, thread: true });
        loadScript();

        const homeItem = document.querySelector('[data-nav-target="home"]');
        const fab = document.querySelector('.mobile-bottom-bar-fab');

        expect(homeItem?.classList.contains('active')).toBe(true);
        expect(homeItem?.getAttribute('aria-current')).toBe('page');

        // FAB is configured for reply
        expect(fab?.getAttribute('data-nav-target')).toBe('reply');
        expect(fab?.getAttribute('href')).toBe('#reply-form');
        expect(fab?.getAttribute('aria-current')).toBeNull();
        expect(fab?.classList.contains('active')).toBe(false);
    });

    it('switches active item to search after htmx swap with search metadata', () => {
        loadScript();

        setMainContentNavigation({ search: true });
        const main = document.getElementById('main-content');
        document.dispatchEvent(new CustomEvent('htmx:afterSwap', { detail: { target: main } }));

        const homeItem = document.querySelector('[data-nav-target="home"]');
        const searchItem = document.querySelector('[data-nav-target="search"]');

        expect(homeItem?.classList.contains('active')).toBe(false);
        expect(searchItem?.classList.contains('active')).toBe(true);
        expect(searchItem?.getAttribute('aria-current')).toBe('page');
    });

    it('ignores partial sub-component htmx swap inside main-content', () => {
        loadScript();

        // Initially on search
        setMainContentNavigation({ search: true });
        const main = document.getElementById('main-content');
        document.dispatchEvent(new CustomEvent('htmx:afterSwap', { detail: { target: main } }));

        // Now a child element within main swaps (e.g. notification badge or comment list)
        const subComponent = document.createElement('div');
        main.appendChild(subComponent);

        // Even if subComponent swaps without dataset change, menu stays intact
        document.dispatchEvent(new CustomEvent('htmx:afterSwap', { detail: { target: subComponent } }));

        const searchItem = document.querySelector('[data-nav-target="search"]');
        expect(searchItem?.classList.contains('active')).toBe(true);
    });

    it('activates the center fab button when navigating to thread creation page', () => {
        setMainContentNavigation({ create: true });
        loadScript();

        const fab = document.querySelector('[data-nav-target="create"]');
        const homeItem = document.querySelector('[data-nav-target="home"]');

        expect(fab?.classList.contains('active')).toBe(true);
        expect(fab?.getAttribute('aria-current')).toBe('page');
        expect(homeItem?.classList.contains('active')).toBe(false);
    });

    it('activates notifications tab when main-content has notifications metadata', () => {
        setMainContentNavigation({ notifications: true });
        loadScript();

        const notifItem = document.querySelector('[data-nav-target="notifications"]');
        expect(notifItem?.classList.contains('active')).toBe(true);
        expect(notifItem?.getAttribute('aria-current')).toBe('page');
    });

    it('activates profile tab when main-content has profile metadata', () => {
        setMainContentNavigation({ profile: true });
        loadScript();

        const profileItem = document.querySelector('[data-nav-target="profile"]');
        expect(profileItem?.classList.contains('active')).toBe(true);
        expect(profileItem?.getAttribute('aria-current')).toBe('page');
    });

    it('leaves all items inactive when metadata is empty or undefined', () => {
        setMainContentNavigation({});
        loadScript();

        const activeItems = document.querySelectorAll('.mobile-bottom-bar [aria-current="page"]');
        expect(activeItems.length).toBe(0);
    });
});
