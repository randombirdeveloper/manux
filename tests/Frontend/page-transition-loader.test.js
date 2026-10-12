import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { setupProgressBar } from '../../themes/default/assets/js/core/progress-bar.js';

describe('Page Transition & Center Loader Lifecycle Test', () => {
    let dom;
    let window;
    let document;
    let bar;

    const setupDom = () => {
        const html = `
            <!doctype html>
            <html lang="tr">
            <body>
                <div id="spa-progress-bar" class="spa-progress-bar"></div>
                <div id="spa-center-loader" class="spa-center-loader" data-loading-text="Yükleniyor..." aria-hidden="true">
                    <span data-loading-label>Yükleniyor...</span>
                </div>
                <main id="main-content">
                    <h1>Initial Page Content</h1>
                </main>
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

        bar = document.getElementById('spa-progress-bar');
    };

    beforeEach(() => {
        vi.useFakeTimers();
        setupDom();
        setupProgressBar();
    });

    afterEach(() => {
        vi.restoreAllMocks();
        vi.useRealTimers();
    });

    it('immediately adds is-page-transitioning class to body and is-active to bar on beforeRequest', () => {
        expect(document.body.classList.contains('is-page-transitioning')).toBe(false);
        expect(bar.classList.contains('is-active')).toBe(false);

        const beforeRequestEvent = new window.CustomEvent('htmx:beforeRequest', {
            bubbles: true,
            detail: {
                boosted: true,
                target: document.getElementById('main-content'),
            }
        });
        document.dispatchEvent(beforeRequestEvent);

        expect(document.body.classList.contains('is-page-transitioning')).toBe(true);
        expect(bar.classList.contains('is-active')).toBe(true);
    });

    it('shows centered theme loader immediately for page transitions', () => {
        const beforeRequestEvent = new window.CustomEvent('htmx:beforeRequest', {
            bubbles: true,
            detail: {
                boosted: true,
                target: document.getElementById('main-content'),
            }
        });
        document.dispatchEvent(beforeRequestEvent);

        let centerLoader = document.getElementById('spa-center-loader');
        expect(centerLoader).not.toBeNull();
        expect(centerLoader.classList.contains('is-visible')).toBe(true);
        expect(centerLoader.getAttribute('aria-hidden')).toBe('false');
        expect(centerLoader.textContent).toContain('Yükleniyor...');
    });

    it('retains loader on afterSwap and clears is-page-transitioning and hides center loader on app:pageReady', () => {
        const beforeRequestEvent = new window.CustomEvent('htmx:beforeRequest', {
            bubbles: true,
            detail: {
                boosted: true,
                target: document.getElementById('main-content'),
            }
        });
        document.dispatchEvent(beforeRequestEvent);

        vi.advanceTimersByTime(160);
        const centerLoader = document.getElementById('spa-center-loader');
        expect(centerLoader.classList.contains('is-visible')).toBe(true);
        expect(document.body.classList.contains('is-page-transitioning')).toBe(true);

        const afterSwapEvent = new window.CustomEvent('htmx:afterSwap', {
            bubbles: true,
            detail: {
                boosted: true,
                target: document.getElementById('main-content'),
                __progressNavId: beforeRequestEvent.detail.__progressNavId,
            }
        });
        document.dispatchEvent(afterSwapEvent);

        expect(document.body.classList.contains('is-page-transitioning')).toBe(true);
        expect(document.body.classList.contains('is-page-assets-pending')).toBe(true);
        expect(document.getElementById('main-content').classList.contains('page-content-pending')).toBe(true);
        expect(centerLoader.classList.contains('is-visible')).toBe(true);

        const pageReadyEvent = new window.CustomEvent('app:pageReady', {
            bubbles: true,
            detail: {
                url: 'https://forum.example.test/forum',
                root: document.getElementById('main-content'),
                navigationId: beforeRequestEvent.detail.__navigationId,
            }
        });
        document.dispatchEvent(pageReadyEvent);

        expect(document.body.classList.contains('is-page-transitioning')).toBe(false);
        expect(document.body.classList.contains('is-page-assets-pending')).toBe(false);
        expect(document.getElementById('main-content').classList.contains('page-content-pending')).toBe(false);
        expect(document.getElementById('main-content').classList.contains('page-content-swapping')).toBe(true);
        expect(centerLoader.classList.contains('is-visible')).toBe(false);
        expect(centerLoader.getAttribute('aria-hidden')).toBe('true');
    });
});
