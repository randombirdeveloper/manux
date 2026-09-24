import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { THEME_MODES, MODE_ICONS, getNextMode, initThemeModeToggle } from '../../themes/default/assets/js/theme/theme-mode-toggle.js';

describe('Theme Mode Toggle Component', () => {
    let dom;
    let window;
    let document;

    const createEnvironment = () => {
        const html = `
            <!doctype html>
            <html data-theme="dark" data-theme-mode="dark">
            <body>
                <div class="theme-mode-wrap relative flex items-center">
                    <button type="button" id="theme-toggle" class="theme-toggle" aria-expanded="false">
                        <i class="fa-solid fa-cloud" data-theme-mode-icon></i>
                    </button>
                    <button type="button" data-theme-mode-arrow aria-expanded="false">
                        <i class="fa-solid fa-chevron-down"></i>
                    </button>
                    <div class="theme-mode-dropdown hidden" role="menu">
                        <button type="button" class="theme-mode-option" data-mode="midnight" role="menuitem">Midnight</button>
                        <button type="button" class="theme-mode-option active" data-mode="dark" role="menuitem" aria-checked="true">Dark</button>
                        <button type="button" class="theme-mode-option" data-mode="light" role="menuitem">Light</button>
                        <button type="button" class="theme-mode-option" data-mode="ocean" role="menuitem">Ocean</button>
                    </div>
                </div>
            </body>
            </html>
        `;

        const virtualConsole = new VirtualConsole();
        virtualConsole.sendTo(console, { omitJSDOMErrors: true });

        dom = new JSDOM(html, {
            url: 'https://forum.example.test',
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
        createEnvironment();
    });

    afterEach(() => {
        vi.useRealTimers();
        vi.restoreAllMocks();
    });

    it('cycles sequentially through midnight -> dark -> light -> ocean -> midnight', () => {
        expect(THEME_MODES).toEqual(['midnight', 'dark', 'light', 'ocean']);
        expect(getNextMode('midnight')).toBe('dark');
        expect(getNextMode('dark')).toBe('light');
        expect(getNextMode('light')).toBe('ocean');
        expect(getNextMode('ocean')).toBe('midnight');
        expect(getNextMode('unknown')).toBe('light');
    });

    it('advances to next theme mode and updates icon on toggle button click', () => {
        window.ThemeManager = {
            getState: vi.fn().mockReturnValue({ mode: 'dark' }),
            apply: vi.fn(),
        };

        initThemeModeToggle(document);

        const toggleBtn = document.querySelector('#theme-toggle');
        const icon = toggleBtn.querySelector('i');
        expect(icon.classList.contains('fa-cloud')).toBe(true);

        toggleBtn.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));

        expect(window.ThemeManager.apply).toHaveBeenCalledWith({ mode: 'light' });
        expect(icon.classList.contains('fa-sun')).toBe(true);
        expect(icon.classList.contains('fa-cloud')).toBe(false);
    });

    it('updates icon through all 4 modes sequentially', () => {
        let currentMode = 'midnight';
        window.ThemeManager = {
            getState: vi.fn(() => ({ mode: currentMode })),
            apply: vi.fn(({ mode }) => {
                currentMode = mode;
            }),
        };

        document.documentElement.dataset.theme = 'midnight';
        document.documentElement.dataset.themeMode = 'midnight';

        initThemeModeToggle(document);

        const toggleBtn = document.querySelector('#theme-toggle');
        const icon = toggleBtn.querySelector('i');
        expect(icon.classList.contains('fa-moon')).toBe(true);

        toggleBtn.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));
        expect(icon.classList.contains('fa-cloud')).toBe(true);
        expect(icon.classList.contains('fa-moon')).toBe(false);

        toggleBtn.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));
        expect(icon.classList.contains('fa-sun')).toBe(true);
        expect(icon.classList.contains('fa-cloud')).toBe(false);

        toggleBtn.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));
        expect(icon.classList.contains('fa-cloud-rain')).toBe(true);
        expect(icon.classList.contains('fa-sun')).toBe(false);

        toggleBtn.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));
        expect(icon.classList.contains('fa-moon')).toBe(true);
        expect(icon.classList.contains('fa-cloud-rain')).toBe(false);
    });

    it('toggles dropdown visibility when arrow button is clicked', () => {
        initThemeModeToggle(document);

        const arrowBtn = document.querySelector('[data-theme-mode-arrow]');
        const dropdown = document.querySelector('.theme-mode-dropdown');

        expect(dropdown.classList.contains('hidden')).toBe(true);

        arrowBtn.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));
        expect(dropdown.classList.contains('hidden')).toBe(false);
        expect(arrowBtn.getAttribute('aria-expanded')).toBe('true');

        arrowBtn.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));
        expect(dropdown.classList.contains('hidden')).toBe(true);
        expect(arrowBtn.getAttribute('aria-expanded')).toBe('false');
    });

    it('opens dropdown on mouseenter and closes on mouseleave with 200ms debounce', () => {
        initThemeModeToggle(document);

        const wrap = document.querySelector('.theme-mode-wrap');
        const dropdown = document.querySelector('.theme-mode-dropdown');

        wrap.dispatchEvent(new window.MouseEvent('mouseenter'));
        expect(dropdown.classList.contains('hidden')).toBe(false);

        wrap.dispatchEvent(new window.MouseEvent('mouseleave'));
        expect(dropdown.classList.contains('hidden')).toBe(false);

        vi.advanceTimersByTime(200);
        expect(dropdown.classList.contains('hidden')).toBe(true);
    });

    it('selects mode directly, updates icon and closes dropdown when option is clicked', () => {
        window.ThemeManager = {
            getState: vi.fn().mockReturnValue({ mode: 'dark' }),
            apply: vi.fn(),
        };

        initThemeModeToggle(document);

        const toggleBtn = document.querySelector('#theme-toggle');
        const icon = toggleBtn.querySelector('i');
        const oceanOpt = document.querySelector('.theme-mode-option[data-mode="ocean"]');
        const dropdown = document.querySelector('.theme-mode-dropdown');
        dropdown.classList.remove('hidden');

        oceanOpt.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));

        expect(window.ThemeManager.apply).toHaveBeenCalledWith({ mode: 'ocean' });
        expect(dropdown.classList.contains('hidden')).toBe(true);
        expect(icon.classList.contains('fa-cloud-rain')).toBe(true);
        expect(oceanOpt.getAttribute('aria-checked')).toBe('true');
        expect(oceanOpt.classList.contains('active')).toBe(true);
    });

    it('syncs icon and dropdown when theme-mode-changed event fires', () => {
        initThemeModeToggle(document);

        const toggleBtn = document.querySelector('#theme-toggle');
        const icon = toggleBtn.querySelector('i');
        const midnightOpt = document.querySelector('.theme-mode-option[data-mode="midnight"]');

        window.dispatchEvent(new window.CustomEvent('theme-mode-changed', {
            detail: { mode: 'midnight', rawMode: 'midnight' }
        }));

        expect(icon.classList.contains('fa-moon')).toBe(true);
        expect(midnightOpt.getAttribute('aria-checked')).toBe('true');
        expect(midnightOpt.classList.contains('active')).toBe(true);
    });

    it('supports arrow key navigation and escape key to close', () => {
        initThemeModeToggle(document);

        const wrap = document.querySelector('.theme-mode-wrap');
        const dropdown = document.querySelector('.theme-mode-dropdown');
        const toggleBtn = document.querySelector('#theme-toggle');

        wrap.dispatchEvent(new window.KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true }));
        expect(dropdown.classList.contains('hidden')).toBe(false);

        wrap.dispatchEvent(new window.KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
        expect(dropdown.classList.contains('hidden')).toBe(true);
        expect(toggleBtn.getAttribute('aria-expanded')).toBe('false');
    });
});
