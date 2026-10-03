import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

describe('Error Page Shared Client System', () => {
    const errorPageJsSource = readFileSync(
        resolve(__dirname, '../../resources/assets/js/error-page.js'),
        'utf8'
    );

    let dom;
    let window;
    let document;
    let root;
    let virtualConsole;

    const setupEnvironment = (options = {}) => {
        const {
            initialThemeSakura = null,
            initialMaintenanceSakura = null,
            initial404Sakura = null,
            prefersReducedMotion = false,
            initialDataSaver = 'off',
            initialThemeMode = 'dark',
            initialAccent = 'crimson'
        } = options;

        const html = `
            <!doctype html>
            <html data-theme="${initialThemeMode}" data-theme-accent="${initialAccent}" class="mode-${initialThemeMode} accent-${initialAccent}">
            <head>
                <meta name="csrf-token" content="test-csrf-token">
            </head>
            <body class="maintenance-body error-page-body">
                <canvas id="sakura-canvas"></canvas>
                <button type="button" id="btn-sakura-toggle" class="active" aria-pressed="true"></button>
                <button type="button" id="btn-open-customizer" data-theme-customizer-toggle></button>

                <div class="anime-bg-wall" id="anime-bg-wall">
                    <div class="anime-row">
                        <div class="anime-row-track">
                            <img src="/assets/maintenance/posters/p_1.webp" class="anime-poster-img" data-no-data-saver="true">
                            <img src="/assets/maintenance/posters/p_2.webp" class="anime-poster-img" data-no-data-saver="true">
                        </div>
                    </div>
                </div>

                <div class="error-card-container glow-card">
                    <span class="error-hero-watermark">500</span>
                    <button type="button" data-error-action="reload" id="btn-reload-action"></button>
                    <button type="button" data-error-action="back" id="btn-back-action"></button>
                    <button type="button" id="btn-go-back"></button>

                    <div id="raw-error-payload">Status: 500</div>
                    <button type="button" id="btn-copy-error" data-original-text="Copy" data-copied-text="Copied!">
                        <span id="copy-text">Copy</span>
                        <i id="copy-icon" class="fa-solid fa-copy"></i>
                    </button>

                    <button type="button" id="btn-toggle-trace">Toggle Trace</button>
                    <div id="trace-container" class="hidden">
                        <div id="raw-trace-payload">Stack trace line 1</div>
                        <button type="button" id="btn-copy-trace" data-original-text="Copy" data-copied-text="Copied!">
                            <span id="copy-trace-text">Copy</span>
                            <i id="copy-trace-icon" class="fa-solid fa-copy"></i>
                        </button>
                    </div>

                    <div data-copyable-card data-copy-value="2026-09-27 12:00:00" id="card-timestamp">
                        <i class="card-icon fa-solid fa-clock"></i>
                        <i class="card-copy-icon fa-solid fa-copy"></i>
                        <span>2026-09-27 12:00:00</span>
                    </div>
                </div>

                <div id="appearance-drawer" class="hidden" data-theme-customizer-panel>
                    <button type="button" id="btn-close-customizer" data-theme-customizer-close></button>

                    <button type="button" data-theme-mode="dark" class="active">Dark</button>
                    <button type="button" data-theme-mode="light">Light</button>
                    <button type="button" data-theme-mode="midnight">Midnight</button>
                    <button type="button" data-theme-mode="ocean">Ocean</button>

                    <button type="button" data-theme-accent="crimson" class="active"><i class="check-icon"></i></button>
                    <button type="button" data-theme-accent="emerald"><i class="check-icon opacity-0"></i></button>
                    <button type="button" data-theme-accent="indigo"><i class="check-icon opacity-0"></i></button>
                    <button type="button" data-theme-accent="amber"><i class="check-icon opacity-0"></i></button>
                    <button type="button" data-theme-accent="cyan"><i class="check-icon opacity-0"></i></button>

                    <input type="range" min="0" max="3" step="1" value="0" id="bg-mode-slider" />
                    <div id="bg-mode-track-fill"></div>
                    <span id="bg-mode-badge">Auto</span>
                    <button type="button" class="perf-slider-tick" data-bg-idx="0" title="Auto"></button>
                    <button type="button" class="perf-slider-tick" data-bg-idx="1" title="Scrolling"></button>
                    <button type="button" class="perf-slider-tick" data-bg-idx="2" title="Static"></button>
                    <button type="button" class="perf-slider-tick" data-bg-idx="3" title="Solid"></button>

                    <div id="datasaver-track-wrap">
                        <input type="range" min="0" max="3" step="1" value="0" id="datasaver-slider" />
                        <div id="datasaver-track-fill"></div>
                        <span id="datasaver-badge">Off</span>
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

        virtualConsole = new VirtualConsole();
        virtualConsole.sendTo(console, { omitJSDOMErrors: true });

        dom = new JSDOM(html, {
            url: 'https://forum.example.test/test-500',
            runScripts: 'outside-only',
            virtualConsole
        });

        window = dom.window;
        document = window.document;
        root = document.documentElement;

        if (initialThemeSakura !== null) {
            window.localStorage.setItem('theme_sakura', initialThemeSakura);
        }
        if (initialMaintenanceSakura !== null) {
            window.localStorage.setItem('maintenance_sakura', initialMaintenanceSakura);
        }
        if (initial404Sakura !== null) {
            window.localStorage.setItem('404_sakura', initial404Sakura);
        }
        if (initialDataSaver) {
            window.localStorage.setItem('data_saver_level', initialDataSaver);
        }

        window.matchMedia = vi.fn().mockImplementation((query) => {
            const matches = query === '(prefers-reduced-motion: reduce)' ? prefersReducedMotion : false;
            return {
                matches,
                media: query,
                onchange: null,
                addListener: vi.fn(),
                removeListener: vi.fn(),
                addEventListener: vi.fn(),
                removeEventListener: vi.fn(),
                dispatchEvent: vi.fn()
            };
        });

        const mockContext2D = {
            clearRect: vi.fn(),
            save: vi.fn(),
            restore: vi.fn(),
            translate: vi.fn(),
            rotate: vi.fn(),
            beginPath: vi.fn(),
            moveTo: vi.fn(),
            bezierCurveTo: vi.fn(),
            fill: vi.fn(),
            fillStyle: ''
        };
        window.HTMLCanvasElement.prototype.getContext = vi.fn().mockReturnValue(mockContext2D);

        window.fetch = vi.fn().mockResolvedValue({
            ok: true,
            status: 200,
            json: async () => ({ status: 'success' })
        });

        window.navigator.clipboard = {
            writeText: vi.fn().mockResolvedValue(undefined)
        };

        window.requestAnimationFrame = vi.fn((cb) => setTimeout(cb, 16));
        window.cancelAnimationFrame = vi.fn((id) => clearTimeout(id));

        window.eval(errorPageJsSource);
        document.dispatchEvent(new window.Event('DOMContentLoaded'));
    };

    it('migrates legacy maintenance_sakura setting on initial boot', () => {
        setupEnvironment({
            initialThemeSakura: null,
            initialMaintenanceSakura: 'false'
        });

        expect(window.localStorage.getItem('theme_sakura')).toBe('false');
        const sakuraBtn = document.getElementById('btn-sakura-toggle');
        expect(sakuraBtn.classList.contains('active')).toBe(false);
        expect(sakuraBtn.getAttribute('aria-pressed')).toBe('false');
    });

    it('migrates legacy 404_sakura setting when maintenance_sakura is absent', () => {
        setupEnvironment({
            initialThemeSakura: null,
            initialMaintenanceSakura: null,
            initial404Sakura: 'false'
        });

        expect(window.localStorage.getItem('theme_sakura')).toBe('false');
        const sakuraBtn = document.getElementById('btn-sakura-toggle');
        expect(sakuraBtn.classList.contains('active')).toBe(false);
    });

    it('toggles sakura effect and synchronizes all keys', () => {
        setupEnvironment();

        const sakuraBtn = document.getElementById('btn-sakura-toggle');
        sakuraBtn.click();

        expect(window.localStorage.getItem('theme_sakura')).toBe('false');
        expect(window.localStorage.getItem('maintenance_sakura')).toBe('false');
        expect(window.localStorage.getItem('404_sakura')).toBe('false');
        expect(sakuraBtn.classList.contains('active')).toBe(false);
        expect(sakuraBtn.getAttribute('aria-pressed')).toBe('false');

        sakuraBtn.click();
        expect(window.localStorage.getItem('theme_sakura')).toBe('true');
        expect(sakuraBtn.classList.contains('active')).toBe(true);
        expect(sakuraBtn.getAttribute('aria-pressed')).toBe('true');
    });

    it('switches between all 4 theme modes immediately and updates DOM', () => {
        setupEnvironment();

        const lightBtn = document.querySelector('button[data-theme-mode="light"]');
        lightBtn.click();

        expect(root.getAttribute('data-theme')).toBe('light');
        expect(root.classList.contains('mode-light')).toBe(true);
        expect(root.classList.contains('light')).toBe(true);
        expect(window.localStorage.getItem('theme_mode')).toBe('light');

        const midnightBtn = document.querySelector('button[data-theme-mode="midnight"]');
        midnightBtn.click();

        expect(root.getAttribute('data-theme')).toBe('midnight');
        expect(root.classList.contains('mode-midnight')).toBe(true);
        expect(window.localStorage.getItem('theme_mode')).toBe('midnight');

        const oceanBtn = document.querySelector('button[data-theme-mode="ocean"]');
        oceanBtn.click();

        expect(root.getAttribute('data-theme')).toBe('ocean');
        expect(root.classList.contains('mode-ocean')).toBe(true);
        expect(window.localStorage.getItem('theme_mode')).toBe('ocean');
    });

    it('switches accent colors and updates CSS variables', () => {
        setupEnvironment();

        const emeraldBtn = document.querySelector('button[data-theme-accent="emerald"]');
        emeraldBtn.click();

        expect(root.getAttribute('data-theme-accent')).toBe('emerald');
        expect(root.classList.contains('accent-emerald')).toBe(true);
        expect(window.localStorage.getItem('theme_accent')).toBe('emerald');
        expect(root.style.getPropertyValue('--color-primary')).toBe('#10b981');
    });

    it('changes background mode and updates wall visibility', () => {
        setupEnvironment();

        const wall = document.getElementById('anime-bg-wall');
        const solidTick = document.querySelector('.perf-slider-tick[data-bg-idx="3"]');
        solidTick.click();

        expect(root.classList.contains('bg-mode-solid')).toBe(true);
        expect(wall.style.display).toBe('none');

        const scrollingTick = document.querySelector('.perf-slider-tick[data-bg-idx="1"]');
        scrollingTick.click();

        expect(root.classList.contains('bg-mode-scrolling')).toBe(true);
        expect(wall.style.display).toBe('');
    });

    it('handles reduced-motion media query and halts animation safely', () => {
        setupEnvironment({ prefersReducedMotion: true });

        const sakuraBtn = document.getElementById('btn-sakura-toggle');
        expect(sakuraBtn.classList.contains('active')).toBe(false);
    });

    it('toggles appearance drawer and handles action buttons', () => {
        setupEnvironment();

        const openBtn = document.getElementById('btn-open-customizer');
        const drawer = document.getElementById('appearance-drawer');
        const closeBtn = document.getElementById('btn-close-customizer');

        openBtn.click();
        expect(drawer.classList.contains('hidden')).toBe(false);

        closeBtn.click();
        expect(drawer.classList.contains('hidden')).toBe(true);

        const reloadBtn = document.getElementById('btn-reload-action');
        let reloadCalled = false;
        virtualConsole.on('jsdomError', (err) => {
            if (err && err.message && err.message.includes('Not implemented: navigation')) {
                reloadCalled = true;
            }
        });
        reloadBtn.click();
        expect(reloadCalled).toBe(true);

        const backBtn = document.getElementById('btn-back-action');
        const historyBackMock = vi.fn();
        window.history.back = historyBackMock;
        backBtn.click();
        expect(historyBackMock).toHaveBeenCalled();
    });

    it('toggles trace container and triggers copy feedbacks', async () => {
        setupEnvironment();

        const traceToggle = document.getElementById('btn-toggle-trace');
        const traceContainer = document.getElementById('trace-container');

        expect(traceContainer.classList.contains('hidden')).toBe(true);
        traceToggle.click();
        expect(traceContainer.classList.contains('hidden')).toBe(false);

        const copyBtn = document.getElementById('btn-copy-error');
        copyBtn.click();
        await new Promise((resolve) => setTimeout(resolve, 0));
        expect(window.navigator.clipboard.writeText).toHaveBeenCalledWith('Status: 500');

        const copyCard = document.getElementById('card-timestamp');
        copyCard.click();
        await new Promise((resolve) => setTimeout(resolve, 0));
        expect(window.navigator.clipboard.writeText).toHaveBeenCalledWith('2026-09-27 12:00:00');
        expect(copyCard.classList.contains('is-copied')).toBe(true);
    });
});
