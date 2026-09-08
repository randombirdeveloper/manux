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
                <button data-theme-mode="dark" aria-pressed="false"></button>
                <button data-theme-mode="light" aria-pressed="false"></button>
                <button data-theme-accent="crimson" aria-pressed="false"><span class="check-icon opacity-0"></span></button>
                <button data-theme-accent="indigo" aria-pressed="false"><span class="check-icon opacity-0"></span></button>
                <button data-nav-mode="sidebar" aria-pressed="false"></button>
                <button data-nav-mode="header" aria-pressed="false"></button>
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

    it('uses the bootstrap navigation adapter and the shared storage key', () => {
        document.querySelector('[data-nav-mode="header"]').click();

        expect(applyNavMode).toHaveBeenCalledOnce();
        expect(applyNavMode).toHaveBeenCalledWith('header');
        expect(localStorage.getItem('admin_nav_mode')).toBe('header');
        expect(document.querySelector('[data-nav-mode="header"]').getAttribute('aria-pressed')).toBe('true');
    });
});
