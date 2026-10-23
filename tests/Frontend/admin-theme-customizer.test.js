import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';
import fs from 'fs';
import path from 'path';

describe('admin theme customizer', () => {
    let animationFrames;
    let applyNavMode;

    beforeAll(() => {
        const storageStore = new Map();
        const mockStorage = {
            getItem: vi.fn((key) => (storageStore.has(key) ? storageStore.get(key) : null)),
            setItem: vi.fn((key, value) => { storageStore.set(key, String(value)); }),
            removeItem: vi.fn((key) => { storageStore.delete(key); }),
            clear: vi.fn(() => { storageStore.clear(); }),
        };
        Object.defineProperty(window, 'localStorage', { value: mockStorage, configurable: true, writable: true });
        Object.defineProperty(global, 'localStorage', { value: mockStorage, configurable: true, writable: true });

        applyNavMode = vi.fn();
        document.body.innerHTML = `
            <button data-theme-customizer-toggle aria-expanded="false"></button>
            <div data-theme-customizer-panel class="hidden">
                <button type="button" data-theme-customizer-close></button>
                <div class="admin-theme-panel__tabs theme-customizer-tabs">
                    <button type="button" data-tab-target="colors" class="active" aria-selected="true"></button>
                    <button type="button" data-tab-target="layout" aria-selected="false"></button>
                </div>
                <div data-tab-pane="colors" class="active">
                    <button data-theme-mode="midnight" aria-pressed="false"></button>
                    <button data-theme-mode="dark" aria-pressed="false"></button>
                    <button data-theme-mode="light" aria-pressed="false"></button>
                    <button data-theme-mode="ocean" aria-pressed="false"></button>
                    <button data-theme-accent="crimson" aria-pressed="false"><span class="check-icon opacity-0"></span></button>
                    <button data-theme-accent="indigo" aria-pressed="false"><span class="check-icon opacity-0"></span></button>
                    <button data-font-preset="modern" aria-pressed="false"></button>
                    <button data-font-preset="jakarta" aria-pressed="false"></button>
                    <button data-font-preset="editorial" aria-pressed="false"></button>
                </div>
                <div data-tab-pane="layout" class="hidden">
                    <button data-nav-mode="sidebar" aria-pressed="false"></button>
                    <button data-nav-mode="header" aria-pressed="false"></button>
                </div>
                <button data-theme-reset></button>
            </div>
        `;
        window.requestAnimationFrame = vi.fn(callback => {
            animationFrames.push(callback);
            return animationFrames.length;
        });
        window.cancelAnimationFrame = vi.fn();
        window.applyNavMode = applyNavMode;

        const scriptContent = fs.readFileSync(
            path.resolve(__dirname, '../../resources/assets/js/admin-theme-customizer.js'),
            'utf-8'
        );
        new Function(scriptContent)();
        document.dispatchEvent(new Event('DOMContentLoaded'));
    });

    beforeEach(() => {
        animationFrames = [];
        applyNavMode.mockClear();
        window.requestAnimationFrame.mockClear();
        window.cancelAnimationFrame.mockClear();
        localStorage.clear();
        document.documentElement.className = 'dark accent-crimson';
        document.documentElement.removeAttribute('data-theme');
        document.documentElement.removeAttribute('data-font-preset');
        document.querySelectorAll('[aria-pressed]').forEach(button => button.setAttribute('aria-pressed', 'false'));
    });

    it('switches mode once and suppresses theme color transitions for one render', () => {
        document.querySelector('[data-theme-mode="light"]').click();

        expect(document.documentElement.classList.contains('light')).toBe(true);
        expect(document.documentElement.classList.contains('dark')).toBe(false);
        expect(document.documentElement.classList.contains('theme-switching')).toBe(true);
        expect(document.documentElement.dataset.theme).toBe('light');
        expect(localStorage.getItem('admin_theme_mode')).toBe('light');
        expect(document.querySelector('[data-theme-mode="light"]').getAttribute('aria-pressed')).toBe('true');

        animationFrames.shift()();
        animationFrames.shift()();

        expect(document.documentElement.classList.contains('theme-switching')).toBe(false);
    });

    it('does not start another transition when the selected mode is already active', () => {
        window.applyThemeMode('dark');

        expect(document.documentElement.classList.contains('theme-switching')).toBe(false);
        expect(window.requestAnimationFrame).not.toHaveBeenCalled();
    });

    it('supports midnight and ocean theme modes', () => {
        document.querySelector('[data-theme-mode="midnight"]').click();
        expect(document.documentElement.classList.contains('midnight')).toBe(true);
        expect(document.documentElement.dataset.theme).toBe('midnight');
        expect(localStorage.getItem('admin_theme_mode')).toBe('midnight');
        expect(document.querySelector('[data-theme-mode="midnight"]').getAttribute('aria-pressed')).toBe('true');

        document.querySelector('[data-theme-mode="ocean"]').click();
        expect(document.documentElement.classList.contains('ocean')).toBe(true);
        expect(document.documentElement.classList.contains('midnight')).toBe(false);
        expect(document.documentElement.dataset.theme).toBe('ocean');
        expect(localStorage.getItem('admin_theme_mode')).toBe('ocean');
        expect(document.querySelector('[data-theme-mode="ocean"]').getAttribute('aria-pressed')).toBe('true');
    });

    it('switches typography font presets and persists preference', () => {
        const jakartaBtn = document.querySelector('[data-font-preset="jakarta"]');
        jakartaBtn.click();
        expect(document.documentElement.dataset.fontPreset).toBe('jakarta');
        expect(localStorage.getItem('admin_font_preset')).toBe('jakarta');
        expect(jakartaBtn.getAttribute('aria-pressed')).toBe('true');

        const editorialBtn = document.querySelector('[data-font-preset="editorial"]');
        editorialBtn.click();
        expect(document.documentElement.dataset.fontPreset).toBe('editorial');
        expect(localStorage.getItem('admin_font_preset')).toBe('editorial');
        expect(editorialBtn.getAttribute('aria-pressed')).toBe('true');
    });

    it('switches between customizer tabs', () => {
        const layoutTab = document.querySelector('[data-tab-target="layout"]');
        const colorsTab = document.querySelector('[data-tab-target="colors"]');
        const layoutPane = document.querySelector('[data-tab-pane="layout"]');
        const colorsPane = document.querySelector('[data-tab-pane="colors"]');

        layoutTab.click();
        expect(layoutTab.classList.contains('active')).toBe(true);
        expect(layoutTab.getAttribute('aria-selected')).toBe('true');
        expect(colorsTab.classList.contains('active')).toBe(false);
        expect(layoutPane.classList.contains('hidden')).toBe(false);
        expect(colorsPane.classList.contains('hidden')).toBe(true);

        colorsTab.click();
        expect(colorsTab.classList.contains('active')).toBe(true);
        expect(colorsPane.classList.contains('hidden')).toBe(false);
        expect(layoutPane.classList.contains('hidden')).toBe(true);
    });

    it('uses the bootstrap navigation adapter and the shared storage key', () => {
        document.querySelector('[data-nav-mode="header"]').click();

        expect(applyNavMode).toHaveBeenCalledOnce();
        expect(applyNavMode).toHaveBeenCalledWith('header');
        expect(localStorage.getItem('admin_nav_mode')).toBe('header');
        expect(document.querySelector('[data-nav-mode="header"]').getAttribute('aria-pressed')).toBe('true');
    });

    it('resets all preferences to defaults', () => {
        document.documentElement.dataset.defaultMode = 'dark';
        document.documentElement.dataset.defaultAccent = 'crimson';
        document.documentElement.dataset.defaultNav = 'sidebar';
        document.documentElement.dataset.defaultFont = 'modern';

        window.applyThemeMode('light');
        window.applyThemeAccent('indigo');
        window.applyNavMode('header');
        window.applyFontPreset('editorial');

        document.querySelector('[data-theme-reset]').click();

        expect(document.documentElement.dataset.theme).toBe('dark');
        expect(document.documentElement.dataset.themeAccent).toBe('crimson');
        expect(document.documentElement.dataset.fontPreset).toBe('modern');
        expect(applyNavMode).toHaveBeenCalledWith('sidebar');
    });
});
