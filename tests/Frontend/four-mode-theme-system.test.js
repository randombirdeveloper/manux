import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

describe('4-Mode Theme Palette System (Midnight, Dark, Light, Ocean)', () => {
    const scriptSource = readFileSync(
        resolve(__dirname, '../../resources/assets/js/theme-customizer.js'),
        'utf8'
    );

    let dom;
    let window;
    let document;
    let root;

    const createEnvironment = () => {
        const html = `
            <!doctype html>
            <html class="dark accent-crimson" data-theme="dark" data-theme-mode="dark" data-theme-accent="crimson">
            <head>
                <meta name="user-id" content="42">
                <meta name="csrf-token" content="test-csrf-token">
            </head>
            <body>
                <button type="button" id="theme-customizer-toggle" data-theme-customizer-toggle aria-expanded="false"></button>
                <div id="theme-customizer-panel" data-theme-customizer-panel class="hidden">
                    <button type="button" data-theme-mode="midnight" aria-pressed="false">Midnight</button>
                    <button type="button" data-theme-mode="dark" aria-pressed="true">Dark</button>
                    <button type="button" data-theme-mode="light" aria-pressed="false">Light</button>
                    <button type="button" data-theme-mode="ocean" aria-pressed="false">Ocean</button>
                    <button type="button" data-theme-reset>Reset</button>
                </div>
            </body>
            </html>
        `;

        const virtualConsole = new VirtualConsole();
        virtualConsole.sendTo(console, { omitJSDOMErrors: true });

        dom = new JSDOM(html, {
            url: 'https://forum.example.test',
            runScripts: 'outside-only',
            virtualConsole,
        });

        window = dom.window;
        document = window.document;
        root = document.documentElement;

        window.fetch = vi.fn().mockResolvedValue({
            ok: true,
            status: 200,
            json: async () => ({ status: 'success' })
        });
    };

    beforeEach(() => {
        createEnvironment();
        window.eval(scriptSource);
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('initializes with default dark mode', () => {
        expect(root.classList.contains('dark')).toBe(true);
        expect(root.dataset.theme).toBe('dark');
        expect(root.dataset.themeMode).toBe('dark');
    });

    it('switches to midnight mode and sets midnight class and dataset', () => {
        const midnightBtn = document.querySelector('button[data-theme-mode="midnight"]');
        midnightBtn.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));

        expect(root.classList.contains('midnight')).toBe(true);
        expect(root.classList.contains('dark')).toBe(true);
        expect(root.classList.contains('light')).toBe(false);
        expect(root.classList.contains('ocean')).toBe(false);
        expect(root.dataset.theme).toBe('midnight');
        expect(root.dataset.themeMode).toBe('midnight');
        expect(midnightBtn.getAttribute('aria-pressed')).toBe('true');
        expect(window.localStorage.getItem('theme_mode')).toBe('midnight');
    });

    it('switches to ocean mode and sets ocean class and dataset', () => {
        const oceanBtn = document.querySelector('button[data-theme-mode="ocean"]');
        oceanBtn.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));

        expect(root.classList.contains('ocean')).toBe(true);
        expect(root.classList.contains('dark')).toBe(true);
        expect(root.classList.contains('light')).toBe(false);
        expect(root.classList.contains('midnight')).toBe(false);
        expect(root.dataset.theme).toBe('ocean');
        expect(root.dataset.themeMode).toBe('ocean');
        expect(oceanBtn.getAttribute('aria-pressed')).toBe('true');
        expect(window.localStorage.getItem('theme_mode')).toBe('ocean');
    });

    it('switches to light mode and clears dark, midnight, and ocean classes', () => {
        const lightBtn = document.querySelector('button[data-theme-mode="light"]');
        lightBtn.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));

        expect(root.classList.contains('light')).toBe(true);
        expect(root.classList.contains('dark')).toBe(false);
        expect(root.classList.contains('midnight')).toBe(false);
        expect(root.classList.contains('ocean')).toBe(false);
        expect(root.dataset.theme).toBe('light');
        expect(root.dataset.themeMode).toBe('light');
        expect(lightBtn.getAttribute('aria-pressed')).toBe('true');
    });

    it('resets to dark default mode when reset button is clicked', () => {
        const midnightBtn = document.querySelector('button[data-theme-mode="midnight"]');
        midnightBtn.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));
        expect(root.dataset.theme).toBe('midnight');

        const resetBtn = document.querySelector('[data-theme-reset]');
        resetBtn.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));

        expect(root.dataset.theme).toBe('dark');
        expect(root.classList.contains('midnight')).toBe(false);
        expect(root.classList.contains('dark')).toBe(true);
    });
});
