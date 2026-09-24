import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

describe('Maintenance and 404 Data Saver High Priority', () => {
    const maintenanceJsSource = readFileSync(
        resolve(__dirname, '../../themes/default/assets/js/pages/maintenance.js'),
        'utf8'
    );
    const notfoundJsSource = readFileSync(
        resolve(__dirname, '../../themes/default/assets/js/pages/404.js'),
        'utf8'
    );

    let dom;
    let window;
    let document;

    const createEnvironment = (scriptSource, initialDs = 'high') => {
        const html = `
            <!doctype html>
            <html data-theme="dark" data-theme-accent="crimson">
            <head>
                <meta name="csrf-token" content="test-token">
            </head>
            <body class="maintenance-body">
                <div class="anime-bg-wall" id="anime-bg-wall">
                    <div class="anime-row"><div class="anime-row-track">
                        <img src="/assets/maintenance/posters/p_1.webp" class="anime-poster-img">
                        <img src="/assets/maintenance/posters/p_2.webp" class="anime-poster-img">
                    </div></div>
                </div>
                <div id="appearance-drawer" class="hidden">
                    <button type="button" data-accent-select="emerald" class="accent-btn accent-btn-emerald"></button>
                    <button type="button" data-accent-select="crimson" class="accent-btn accent-btn-crimson active"></button>

                    <input type="range" min="0" max="3" step="1" value="0" id="bg-mode-slider" />
                    <div id="bg-mode-track-fill"></div>
                    <span id="bg-mode-badge"></span>
                    <button type="button" class="perf-slider-tick" data-bg-idx="0" title="Auto"></button>
                    <button type="button" class="perf-slider-tick" data-bg-idx="1" title="Scrolling"></button>
                    <button type="button" class="perf-slider-tick" data-bg-idx="2" title="Static"></button>
                    <button type="button" class="perf-slider-tick" data-bg-idx="3" title="Solid"></button>

                    <div id="datasaver-track-wrap">
                        <input type="range" min="0" max="3" step="1" value="0" id="datasaver-slider" />
                        <div id="datasaver-track-fill"></div>
                        <span id="datasaver-badge"></span>
                        <button type="button" class="perf-slider-tick" data-ds-idx="0" title="Off"></button>
                        <button type="button" class="perf-slider-tick" data-ds-idx="1" title="Low"></button>
                        <button type="button" class="perf-slider-tick" data-ds-idx="2" title="Medium"></button>
                        <button type="button" class="perf-slider-tick" data-ds-idx="3" title="High"></button>
                    </div>
                    <div class="data-saver-auto-footer">
                        <input type="checkbox" id="datasaver-auto-check" />
                    </div>
                </div>
            </body>
            </html>
        `;

        const virtualConsole = new VirtualConsole();
        virtualConsole.sendTo(console, { omitJSDOMErrors: true });

        dom = new JSDOM(html, {
            url: 'https://forum.example.test/maintenance',
            runScripts: 'outside-only',
            virtualConsole,
        });

        window = dom.window;
        document = window.document;

        const store = new Map();
        if (initialDs) store.set('data_saver_level', initialDs);
        store.set('theme_bg_mode', 'scrolling');

        Object.defineProperty(window, 'localStorage', {
            value: {
                getItem: vi.fn((key) => store.get(key) || null),
                setItem: vi.fn((key, val) => store.set(key, String(val))),
                removeItem: vi.fn((key) => store.delete(key)),
                clear: vi.fn(() => store.clear())
            },
            configurable: true
        });

        window.eval(scriptSource);
    };

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('strips poster src and sets solid mode when Data Saver is high on maintenance page', () => {
        createEnvironment(maintenanceJsSource, 'high');
        document.dispatchEvent(new window.Event('DOMContentLoaded'));

        const wall = document.getElementById('anime-bg-wall');
        expect(wall.style.display).toBe('none');
        expect(document.documentElement.classList.contains('bg-mode-solid')).toBe(true);

        const imgs = wall.querySelectorAll('img.anime-poster-img');
        imgs.forEach((img) => {
            expect(img.getAttribute('src')).toBeNull();
            expect(img.getAttribute('data-poster-src')).toBeTruthy();
        });
    });

    it('restores poster src and display when Data Saver is lowered to off', () => {
        createEnvironment(maintenanceJsSource, 'high');
        document.dispatchEvent(new window.Event('DOMContentLoaded'));

        const offTick = document.querySelector('.perf-slider-tick[data-ds-idx="0"]');
        offTick.dispatchEvent(new window.Event('click', { bubbles: true }));

        const wall = document.getElementById('anime-bg-wall');
        expect(wall.style.display).toBe('');
        expect(document.documentElement.classList.contains('bg-mode-scrolling')).toBe(true);

        const imgs = wall.querySelectorAll('img.anime-poster-img');
        imgs.forEach((img) => {
            expect(img.getAttribute('src')).toContain('/assets/maintenance/posters/');
        });
    });

    it('properly toggles auto datasaver and disables/enables properly without getting stuck', () => {
        createEnvironment(maintenanceJsSource, 'off');
        document.dispatchEvent(new window.Event('DOMContentLoaded'));

        const autoCheck = document.getElementById('datasaver-auto-check');
        const wrap = document.getElementById('datasaver-track-wrap');

        autoCheck.checked = true;
        autoCheck.dispatchEvent(new window.Event('change', { bubbles: true }));
        expect(wrap.classList.contains('is-disabled')).toBe(true);

        autoCheck.checked = false;
        autoCheck.dispatchEvent(new window.Event('change', { bubbles: true }));
        expect(wrap.classList.contains('is-disabled')).toBe(false);
        expect(document.getElementById('datasaver-slider').value).toBe('0');
    });

    it('turns off auto mode when a slider tick is clicked', () => {
        createEnvironment(maintenanceJsSource, 'auto');
        document.dispatchEvent(new window.Event('DOMContentLoaded'));

        const autoCheck = document.getElementById('datasaver-auto-check');
        expect(autoCheck.checked).toBe(true);

        const lowTick = document.querySelector('.perf-slider-tick[data-ds-idx="1"]');
        lowTick.dispatchEvent(new window.Event('click', { bubbles: true }));

        expect(autoCheck.checked).toBe(false);
        expect(document.getElementById('datasaver-track-wrap').classList.contains('is-disabled')).toBe(false);
    });

    it('prevents loading images even if scrolling mode is selected while Data Saver is high on 404 page', () => {
        createEnvironment(notfoundJsSource, 'high');
        document.dispatchEvent(new window.Event('DOMContentLoaded'));

        const scrollTick = document.querySelector('.perf-slider-tick[data-bg-idx="1"]');
        scrollTick.dispatchEvent(new window.Event('click', { bubbles: true }));

        const wall = document.getElementById('anime-bg-wall');
        expect(wall.style.display).toBe('none');
        expect(document.documentElement.classList.contains('bg-mode-solid')).toBe(true);

        const imgs = wall.querySelectorAll('img.anime-poster-img');
        imgs.forEach((img) => {
            expect(img.getAttribute('src')).toBeNull();
            expect(img.getAttribute('data-poster-src')).toBeTruthy();
        });
    });
});
