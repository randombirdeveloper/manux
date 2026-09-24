import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';
import fs from 'fs';
import path from 'path';

describe('admin login appearance client script', () => {
    let storageStore;

    beforeAll(() => {
        storageStore = new Map();
        const mockStorage = {
            getItem: vi.fn((key) => (storageStore.has(key) ? storageStore.get(key) : null)),
            setItem: vi.fn((key, value) => { storageStore.set(key, String(value)); }),
            removeItem: vi.fn((key) => { storageStore.delete(key); }),
            clear: vi.fn(() => { storageStore.clear(); }),
        };
        Object.defineProperty(window, 'localStorage', { value: mockStorage, configurable: true, writable: true });
        Object.defineProperty(global, 'localStorage', { value: mockStorage, configurable: true, writable: true });
        HTMLCanvasElement.prototype.getContext = vi.fn(() => ({
            clearRect: vi.fn(),
            beginPath: vi.fn(),
            arc: vi.fn(),
            fill: vi.fn(),
            save: vi.fn(),
            translate: vi.fn(),
            rotate: vi.fn(),
            moveTo: vi.fn(),
            bezierCurveTo: vi.fn(),
            restore: vi.fn()
        }));
    });

    beforeEach(() => {
        storageStore.clear();
        document.documentElement.className = 'dark accent-crimson';
        document.documentElement.dataset.theme = 'dark';
        document.documentElement.dataset.themeAccent = 'crimson';
        document.body.className = 'admin-login-body';
        document.body.dataset.adminBg = 'moving_posters';

        document.body.innerHTML = `
            <button type="button" id="admin-login-appearance-toggle" aria-expanded="false"></button>
            <button type="button" id="btn-sakura-toggle"></button>
            <div id="admin-login-appearance-drawer" class="hidden">
                <button type="button" id="admin-login-appearance-close"></button>
                <button type="button" data-set-mode="light"></button>
                <button type="button" data-set-mode="dark"></button>
                <button type="button" data-set-mode="midnight"></button>
                <button type="button" data-set-mode="ocean"></button>
                <button type="button" data-set-accent="emerald"></button>
                <button type="button" data-set-bg="solid"></button>
                <button type="button" id="admin-login-appearance-reset"></button>
            </div>
            <div class="admin-login-wall"></div>
            <div class="admin-login-overlay"></div>
            <div class="admin-login-spotlight"></div>
            <div class="admin-login-card admin-login-card--glass admin-login-card--rounded"></div>
            <canvas id="particles-canvas"></canvas>
            <canvas id="sakura-canvas"></canvas>
        `;

        const scriptContent = fs.readFileSync(
            path.resolve(__dirname, '../../resources/assets/js/admin-login.js'),
            'utf-8'
        );
        new Function(scriptContent)();
    });

    it('toggles drawer visibility on button click', () => {
        const toggleBtn = document.getElementById('admin-login-appearance-toggle');
        const drawer = document.getElementById('admin-login-appearance-drawer');

        expect(drawer.classList.contains('hidden')).toBe(true);
        toggleBtn.click();
        expect(drawer.classList.contains('hidden')).toBe(false);
        expect(toggleBtn.getAttribute('aria-expanded')).toBe('true');

        const closeBtn = document.getElementById('admin-login-appearance-close');
        closeBtn.click();
        expect(drawer.classList.contains('hidden')).toBe(true);
        expect(toggleBtn.getAttribute('aria-expanded')).toBe('false');
    });

    it('updates mode and persists to localStorage on mode click', () => {
        const lightBtn = document.querySelector('[data-set-mode="light"]');
        lightBtn.click();

        expect(document.documentElement.classList.contains('light')).toBe(true);
        expect(document.documentElement.classList.contains('dark')).toBe(false);
        expect(document.documentElement.dataset.theme).toBe('light');

        const saved = JSON.parse(localStorage.getItem('admin_login_appearance_v1'));
        expect(saved.themeMode).toBe('light');

        const midnightBtn = document.querySelector('[data-set-mode="midnight"]');
        midnightBtn.click();
        expect(document.documentElement.dataset.theme).toBe('midnight');
        expect(document.documentElement.classList.contains('mode-midnight')).toBe(true);
    });

    it('updates accent on accent click', () => {
        const emeraldBtn = document.querySelector('[data-set-accent="emerald"]');
        emeraldBtn.click();

        expect(document.documentElement.classList.contains('accent-emerald')).toBe(true);
        expect(document.documentElement.dataset.themeAccent).toBe('emerald');

        const saved = JSON.parse(localStorage.getItem('admin_login_appearance_v1'));
        expect(saved.accent).toBe('emerald');
    });

    it('updates background mode on background click', () => {
        const solidBtn = document.querySelector('[data-set-bg="solid"]');
        if (solidBtn) {
            solidBtn.click();
            expect(document.body.dataset.adminBg).toBe('solid');
        }

        const slider = document.createElement('input');
        slider.id = 'bg-mode-slider';
        slider.type = 'range';
        slider.value = '3';
        document.body.appendChild(slider);

        const event = new Event('input', { bubbles: true });
        slider.value = '3';
        slider.dispatchEvent(event);
        expect(document.body.dataset.adminBg).toBe('solid');
    });

    it('toggles sakura mode on sakura button click', () => {
        const sakuraBtn = document.getElementById('btn-sakura-toggle');
        expect(sakuraBtn).not.toBeNull();
        sakuraBtn.click();
        expect(localStorage.getItem('admin_login_sakura')).toBe('false');
        sakuraBtn.click();
        expect(localStorage.getItem('admin_login_sakura')).toBe('true');
    });

    it('responds to postMessage live preview update', () => {
        window.dispatchEvent(new MessageEvent('message', {
            origin: window.location.origin,
            data: {
                type: 'admin_login_preview_update',
                config: {
                    background_type: 'static_posters',
                    card_width: 480,
                    overlay_opacity: 0.9,
                    animation_speed: 'fast',
                    card_surface: 'opaque',
                    card_corners: 'soft',
                    theme_mode: 'light',
                    theme_accent: 'cyan'
                }
            }
        }));

        expect(document.body.dataset.adminBg).toBe('static_posters');
        expect(document.body.dataset.adminSpeed).toBe('fast');
        expect(document.documentElement.dataset.cardWidth).toBe('480');
        expect(document.documentElement.dataset.overlayOpacity).toBe('90');

        const card = document.querySelector('.admin-login-card');
        expect(card.classList.contains('admin-login-card--opaque')).toBe(true);
        expect(card.classList.contains('admin-login-card--soft')).toBe(true);
    });

    it('pauses motion when document is hidden', () => {
        Object.defineProperty(document, 'hidden', { value: true, configurable: true });
        document.dispatchEvent(new Event('visibilitychange'));

        expect(document.body.classList.contains('admin-login-motion-paused')).toBe(true);

        Object.defineProperty(document, 'hidden', { value: false, configurable: true });
        document.dispatchEvent(new Event('visibilitychange'));

        expect(document.body.classList.contains('admin-login-motion-paused')).toBe(false);
    });

    it('executes countdown and redirects after specified seconds', () => {
        vi.useFakeTimers();
        const countdownEl = document.createElement('span');
        countdownEl.id = 'countdown-text';
        countdownEl.textContent = '5 saniye içinde yönlendiriliyorsunuz...';
        document.body.appendChild(countdownEl);

        const actionLink = document.createElement('a');
        actionLink.className = 'admin-login-btn-full';
        actionLink.href = '/admin';
        document.body.appendChild(actionLink);

        document.body.dataset.countdownUrl = '/admin';
        document.body.dataset.countdownTemplate = ':seconds saniye içinde yönlendiriliyorsunuz...';
        document.body.dataset.countdownSeconds = '5';

        const assignMock = vi.fn();
        delete window.location;
        window.location = { assign: assignMock, href: '' };

        const scriptContent = fs.readFileSync(
            path.resolve(__dirname, '../../resources/assets/js/admin-login.js'),
            'utf-8'
        );
        new Function(scriptContent)();

        expect(countdownEl.textContent).toBe('5 saniye içinde yönlendiriliyorsunuz...');

        vi.advanceTimersByTime(1000);
        expect(countdownEl.textContent).toBe('4 saniye içinde yönlendiriliyorsunuz...');

        vi.advanceTimersByTime(4000);
        expect(countdownEl.textContent).toBe('0 saniye içinde yönlendiriliyorsunuz...');
        expect(assignMock).toHaveBeenCalledWith('/admin');

        vi.useRealTimers();
    });
});
