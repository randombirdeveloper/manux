import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { initInstantPreload } from '../../themes/default/assets/js/navigation/instant-preload.js';

describe('Instant Hover Preloading Test', () => {
    let dom;
    let window;
    let document;

    const setupDom = () => {
        const html = `
            <!doctype html>
            <html>
            <head></head>
            <body>
                <a href="/categories/general" id="link-valid">General Category</a>
                <a href="/api/v1/search" id="link-api">API Link</a>
                <a href="/logout" id="link-logout">Logout Link</a>
                <a href="https://external.example.com" id="link-external">External Link</a>
            </body>
            </html>
        `;

        const virtualConsole = new VirtualConsole();
        virtualConsole.sendTo(console, { omitJSDOMErrors: true });

        dom = new JSDOM(html, {
            url: 'https://forum.example.test/forum',
            runScripts: 'dangerously',
            virtualConsole,
        });

        window = dom.window;
        document = window.document;
        globalThis.document = document;
        globalThis.window = window;
    };

    beforeEach(() => {
        vi.useFakeTimers();
        setupDom();
        window.__instantPreloadInitialized = false;
        initInstantPreload();
    });

    afterEach(() => {
        vi.restoreAllMocks();
        vi.useRealTimers();
    });

    it('prefetches valid internal link after 65ms hover debounce', () => {
        const link = document.getElementById('link-valid');
        expect(document.head.querySelector('link[rel="prefetch"]')).toBeNull();

        const mouseoverEvent = new window.MouseEvent('mouseover', { bubbles: true });
        link.dispatchEvent(mouseoverEvent);

        vi.advanceTimersByTime(50);
        expect(document.head.querySelector('link[rel="prefetch"]')).toBeNull();

        vi.advanceTimersByTime(20);
        const prefetchEl = document.head.querySelector('link[rel="prefetch"]');
        expect(prefetchEl).not.toBeNull();
        expect(prefetchEl.href).toBe('https://forum.example.test/categories/general');
    });

    it('ignores non-eligible links such as API, logout, and external targets', () => {
        const linkApi = document.getElementById('link-api');
        linkApi.dispatchEvent(new window.MouseEvent('mouseover', { bubbles: true }));

        const linkLogout = document.getElementById('link-logout');
        linkLogout.dispatchEvent(new window.MouseEvent('mouseover', { bubbles: true }));

        const linkExternal = document.getElementById('link-external');
        linkExternal.dispatchEvent(new window.MouseEvent('mouseover', { bubbles: true }));

        vi.advanceTimersByTime(100);
        expect(document.head.querySelector('link[rel="prefetch"]')).toBeNull();
    });
});
