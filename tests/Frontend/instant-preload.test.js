import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';

describe('Instant Hover Preloading Test', () => {
    let dom;
    let window;
    let document;
    let fetchMock;
    let initInstantPreload;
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

    beforeEach(async () => {
        vi.useFakeTimers();
        vi.resetModules();
        setupDom();
        fetchMock = vi.fn(() => Promise.resolve(new Response('', { headers: { 'Cache-Control': 'public, max-age=60' } })));
        globalThis.fetch = fetchMock;
        window.__instantPreloadInitialized = false;
        ({ initInstantPreload } = await import('../../themes/default/assets/js/navigation/instant-preload.js'));
        initInstantPreload();
    });

    afterEach(() => {
        vi.restoreAllMocks();
        vi.useRealTimers();
    });

    it('prefetches valid internal link with htmx headers after 120ms hover debounce', () => {
        const link = document.getElementById('link-valid');
        expect(fetchMock).not.toHaveBeenCalled();

        link.dispatchEvent(new window.MouseEvent('mouseover', { bubbles: true }));

        vi.advanceTimersByTime(100);
        expect(fetchMock).not.toHaveBeenCalled();

        vi.advanceTimersByTime(30);
        expect(fetchMock).toHaveBeenCalledTimes(1);
        const [url, options] = fetchMock.mock.calls[0];
        expect(url).toBe('https://forum.example.test/categories/general');
        expect(options.headers['HX-Request']).toBe('true');
        expect(options.headers['HX-Boosted']).toBe('true');
        expect(document.head.querySelector('link[rel="prefetch"]')).toBeNull();
    });

    it('aborts the in-flight prefetch when a real htmx request starts', () => {
        document.getElementById('link-valid').dispatchEvent(new window.MouseEvent('mouseover', { bubbles: true }));
        vi.advanceTimersByTime(130);

        const { signal } = fetchMock.mock.calls[0][1];
        expect(signal.aborted).toBe(false);

        document.dispatchEvent(new window.CustomEvent('htmx:beforeRequest'));
        expect(signal.aborted).toBe(true);
    });

    it('stops prefetching once a response proves it cannot be reused', async () => {
        fetchMock.mockImplementation(() => Promise.resolve(new Response('', { headers: { 'Cache-Control': 'private, no-store' } })));
        document.body.insertAdjacentHTML('beforeend', '<a href="/categories/second" id="link-second">Second</a>');

        document.getElementById('link-valid').dispatchEvent(new window.MouseEvent('mouseover', { bubbles: true }));
        vi.advanceTimersByTime(130);
        await vi.advanceTimersByTimeAsync(0);

        document.getElementById('link-second').dispatchEvent(new window.MouseEvent('mouseover', { bubbles: true }));
        vi.advanceTimersByTime(130);
        expect(fetchMock).toHaveBeenCalledTimes(1);
    });

    it('ignores non-eligible links such as API, logout, and external targets', () => {
        const linkApi = document.getElementById('link-api');
        linkApi.dispatchEvent(new window.MouseEvent('mouseover', { bubbles: true }));

        const linkLogout = document.getElementById('link-logout');
        linkLogout.dispatchEvent(new window.MouseEvent('mouseover', { bubbles: true }));

        const linkExternal = document.getElementById('link-external');
        linkExternal.dispatchEvent(new window.MouseEvent('mouseover', { bubbles: true }));

        vi.advanceTimersByTime(200);
        expect(fetchMock).not.toHaveBeenCalled();
    });
});
