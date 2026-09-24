import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { routePath } from './routes.js';

describe('Unified ThemeManager & Transition Optimization', () => {
    const scriptSource = readFileSync(
        resolve(__dirname, '../../resources/assets/js/theme-customizer.js'),
        'utf8'
    );

    let dom;
    let window;
    let document;
    let root;
    let animationFrames = [];

    const createEnvironment = (options = {}) => {
        const userId = options.userId !== undefined ? options.userId : '42';
        const html = `
            <!doctype html>
            <html class="dark accent-crimson" data-theme="dark" data-theme-mode="dark" data-theme-accent="crimson">
            <head>
                <meta name="user-id" content="${userId}">
                <meta name="csrf-token" content="test-csrf-token">
            </head>
            <body>
                <button type="button" id="theme-toggle" aria-label="Toggle Theme"></button>
                <button type="button" id="mobile-theme-toggle" aria-label="Mobile Toggle Theme"></button>
                <button type="button" id="theme-customizer-toggle" data-theme-customizer-toggle aria-expanded="false"></button>

                <div id="theme-customizer-panel" data-theme-customizer-panel data-swal-error-title="Ayarlar kaydedilemedi" class="hidden">
                    <button type="button" data-theme-customizer-close>Close</button>
                    <button type="button" data-theme-mode="dark" aria-pressed="true">Dark</button>
                    <button type="button" data-theme-mode="light" aria-pressed="false">Light</button>
                    <button type="button" data-theme-mode="auto" aria-pressed="false">Auto</button>
                    <button type="button" data-theme-accent="crimson" aria-pressed="true"><span class="check-icon"></span></button>
                    <button type="button" data-theme-accent="indigo" aria-pressed="false"><span class="check-icon opacity-0"></span></button>
                    <button type="button" data-theme-layout="classic" aria-pressed="true">Header</button>
                    <button type="button" data-theme-layout="sidebar" aria-pressed="false">Sidebar</button>
                    <button type="button" data-theme-reset>Reset</button>
                </div>

                <form id="theme-preferences-form" action="${routePath('api.v1.put.user.theme.preferences')}" method="POST">
                    <select name="mode">
                        <option value="dark" selected>Dark</option>
                        <option value="light">Light</option>
                    </select>
                    <button type="submit">Save</button>
                </form>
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

        animationFrames = [];
        window.requestAnimationFrame = vi.fn((cb) => {
            animationFrames.push(cb);
            return animationFrames.length;
        });
        window.cancelAnimationFrame = vi.fn((id) => {
            if (id > 0 && id <= animationFrames.length) {
                animationFrames[id - 1] = () => {};
            }
        });

        window.fetch = vi.fn().mockResolvedValue({
            ok: true,
            status: 200,
            json: async () => ({ status: 'success' })
        });

        window.Swal = {
            fire: vi.fn()
        };
    };

    const flushAnimationFrames = () => {
        while (animationFrames.length > 0) {
            const cb = animationFrames.shift();
            cb();
        }
    };

    afterEach(() => {
        vi.useRealTimers();
        if (dom && dom.window) {
            dom.window.close();
        }
    });

    it('initializes and applies stored theme with legacy migration and auto mode', () => {
        createEnvironment({ userId: '10' });
        window.localStorage.setItem('theme', 'light');
        window.localStorage.setItem('theme_accent', 'indigo');

        window.eval(scriptSource);

        expect(window.ThemeManager).toBeDefined();
        expect(root.classList.contains('light')).toBe(true);
        expect(root.classList.contains('dark')).toBe(false);
        expect(root.dataset.theme).toBe('light');
        expect(root.dataset.themeMode).toBe('light');
        expect(root.classList.contains('accent-indigo')).toBe(true);
        // Legacy theme key migrated to theme_mode
        expect(window.localStorage.getItem('theme_mode')).toBe('light');
        expect(window.localStorage.getItem('theme')).toBeNull();
    });

    it('suppresses transitions with .theme-switching and releases after two animation frames', () => {
        createEnvironment();
        window.eval(scriptSource);

        expect(root.classList.contains('theme-switching')).toBe(false);

        // Switch to light mode
        window.ThemeManager.apply({ mode: 'light' });

        expect(root.classList.contains('theme-switching')).toBe(true);
        expect(root.classList.contains('light')).toBe(true);
        expect(root.dataset.theme).toBe('light');
        expect(window.requestAnimationFrame).toHaveBeenCalled();

        // 1st animation frame: still switching
        const firstFrame = animationFrames.shift();
        firstFrame();
        expect(root.classList.contains('theme-switching')).toBe(true);

        // 2nd animation frame: switching released
        const secondFrame = animationFrames.shift();
        secondFrame();
        expect(root.classList.contains('theme-switching')).toBe(false);
    });

    it('cancels previous transition frame on rapid selections (20 rapid clicks) and preserves last preference', () => {
        createEnvironment();
        window.eval(scriptSource);

        const cancelSpy = window.cancelAnimationFrame;

        const accents = ['crimson', 'indigo', 'emerald', 'amber', 'cyan'];
        for (let i = 0; i < 20; i++) {
            const accent = accents[i % accents.length];
            const mode = i % 2 === 0 ? 'light' : 'dark';
            window.ThemeManager.apply({ mode, accent });
        }

        expect(cancelSpy).toHaveBeenCalled();
        expect(root.classList.contains('theme-switching')).toBe(true);
        expect(window.ThemeManager.getState().accent).toBe('cyan');
        expect(window.ThemeManager.getState().rawMode).toBe('dark');

        flushAnimationFrames();
        expect(root.classList.contains('theme-switching')).toBe(false);
        expect(root.classList.contains('accent-cyan')).toBe(true);
    });

    it('does nothing when the same mode or accent is selected again', () => {
        createEnvironment();
        window.eval(scriptSource);

        animationFrames = [];
        window.requestAnimationFrame.mockClear();
        const modeChangedListener = vi.fn();
        window.addEventListener('theme-mode-changed', modeChangedListener);

        // Select current mode ('dark') again
        const result = window.ThemeManager.apply({ mode: 'dark' });

        expect(result).toBe(false);
        expect(root.classList.contains('theme-switching')).toBe(false);
        expect(window.requestAnimationFrame).not.toHaveBeenCalled();
        expect(modeChangedListener).not.toHaveBeenCalled();
    });

    it('dispatches theme-mode-changed event with { mode, rawMode } contract once per actual change', () => {
        createEnvironment();
        window.eval(scriptSource);

        const events = [];
        window.addEventListener('theme-mode-changed', (e) => {
            events.push(e.detail);
        });

        window.ThemeManager.apply({ mode: 'light' });
        window.ThemeManager.apply({ mode: 'light' }); // No-op
        window.ThemeManager.apply({ accent: 'indigo' }); // Mode did not change

        expect(events).toHaveLength(1);
        expect(events[0]).toEqual({ mode: 'light', rawMode: 'light' });
    });

    it('delegates clicks from header buttons, customizer panel buttons, and reset button', () => {
        createEnvironment();
        window.eval(scriptSource);

        // Header toggle: toggles dark -> light
        document.getElementById('theme-toggle').click();
        expect(window.ThemeManager.getState().mode).toBe('light');
        expect(root.dataset.theme).toBe('light');

        // Customizer accent button: changes to indigo
        document.querySelector('button[data-theme-accent="indigo"]').click();
        expect(window.ThemeManager.getState().accent).toBe('indigo');
        expect(root.classList.contains('accent-indigo')).toBe(true);
        expect(document.querySelector('button[data-theme-accent="indigo"]').getAttribute('aria-pressed')).toBe('true');

        // Reset button: resets to dark, crimson
        document.querySelector('[data-theme-reset]').click();
        expect(window.ThemeManager.getState().mode).toBe('dark');
        expect(window.ThemeManager.getState().accent).toBe('crimson');
        expect(root.dataset.theme).toBe('dark');
        expect(root.classList.contains('accent-crimson')).toBe(true);
    });

    it('optimistically applies UI immediately without waiting for server response', () => {
        createEnvironment({ userId: '1' });
        // Slow backend
        window.fetch = vi.fn().mockImplementation(() => new Promise((resolve) => setTimeout(resolve, 5000)));
        window.eval(scriptSource);

        window.ThemeManager.apply({ mode: 'light' });

        // DOM and state changed immediately
        expect(window.ThemeManager.getState().mode).toBe('light');
        expect(root.dataset.theme).toBe('light');
    });

    it('debounces backend saves by 300ms for members and keeps only 1 in-flight request with trailing queue', async () => {
        vi.useFakeTimers();
        createEnvironment({ userId: '99' });

        let activeFetches = 0;
        let maxConcurrentFetches = 0;
        const fetchCalls = [];

        window.fetch = vi.fn().mockImplementation(async (url, options) => {
            activeFetches++;
            maxConcurrentFetches = Math.max(maxConcurrentFetches, activeFetches);
            fetchCalls.push(JSON.parse(options.body));
            await new Promise((r) => setTimeout(r, 100));
            activeFetches--;
            return { ok: true, status: 200 };
        });

        window.eval(scriptSource);

        // Member rapid selections
        window.ThemeManager.apply({ mode: 'light' });
        vi.advanceTimersByTime(100);
        window.ThemeManager.apply({ accent: 'indigo' });
        vi.advanceTimersByTime(100);
        window.ThemeManager.apply({ accent: 'emerald' });

        // Total time 200ms < 300ms debounce: no fetch yet
        expect(fetchCalls).toHaveLength(0);

        // Advance 300ms: debounce fires, first fetch starts
        vi.advanceTimersByTime(300);
        expect(window.fetch).toHaveBeenCalledTimes(1);

        // While first fetch is in flight, user selects cyan
        window.ThemeManager.apply({ accent: 'cyan' });
        vi.advanceTimersByTime(300);

        // Advance enough for both requests to complete
        await vi.advanceTimersByTimeAsync(300);

        expect(maxConcurrentFetches).toBe(1);
        expect(fetchCalls.length).toBeGreaterThanOrEqual(1);
        const lastCall = fetchCalls[fetchCalls.length - 1];
        expect(lastCall.accent).toBe('cyan');
    });

    it('stores preferences locally for guests without sending API save requests', () => {
        vi.useFakeTimers();
        createEnvironment({ userId: '0' }); // Guest!
        window.eval(scriptSource);

        window.ThemeManager.apply({ mode: 'light', accent: 'cyan' });

        vi.advanceTimersByTime(1000);

        expect(window.fetch).not.toHaveBeenCalled();
        expect(window.localStorage.getItem('theme_mode')).toBe('light');
        expect(window.localStorage.getItem('theme_accent')).toBe('cyan');
        expect(root.dataset.theme).toBe('light');
        expect(root.classList.contains('accent-cyan')).toBe(true);
    });

    it('shows translated error notification once on save failure without breaking local UI', async () => {
        vi.useFakeTimers();
        createEnvironment({ userId: '5' });
        window.fetch = vi.fn().mockRejectedValue(new Error('Network error'));
        window.eval(scriptSource);

        window.ThemeManager.apply({ mode: 'light' });
        await vi.advanceTimersByTimeAsync(500);

        expect(window.Swal.fire).toHaveBeenCalledTimes(1);
        expect(window.Swal.fire).toHaveBeenCalledWith(expect.objectContaining({
            title: 'Ayarlar kaydedilemedi',
            icon: 'error',
        }));
        // UI stays light
        expect(root.dataset.theme).toBe('light');
        expect(window.ThemeManager.getState().mode).toBe('light');

        // Another failure should not spam toasts
        window.ThemeManager.apply({ accent: 'indigo' });
        await vi.advanceTimersByTimeAsync(500);
        expect(window.Swal.fire).toHaveBeenCalledTimes(1);
    });

    it('synchronizes control states after HTMX swap without reinitializing the theme engine', () => {
        createEnvironment();
        window.eval(scriptSource);

        window.ThemeManager.apply({ mode: 'light', accent: 'indigo' });

        // Simulate HTMX swapping a new panel into DOM
        const newPanelContainer = document.createElement('div');
        newPanelContainer.innerHTML = `
            <div data-theme-customizer-panel>
                <button type="button" data-theme-mode="dark" aria-pressed="true">Dark</button>
                <button type="button" data-theme-mode="light" aria-pressed="false">Light</button>
                <button type="button" data-theme-accent="indigo" aria-pressed="false"><span class="check-icon opacity-0"></span></button>
            </div>
        `;
        document.body.appendChild(newPanelContainer);

        document.dispatchEvent(new window.CustomEvent('htmx:afterSwap', {
            detail: { target: newPanelContainer }
        }));

        const newLightBtn = newPanelContainer.querySelector('button[data-theme-mode="light"]');
        const newIndigoBtn = newPanelContainer.querySelector('button[data-theme-accent="indigo"]');
        const newCheck = newIndigoBtn.querySelector('.check-icon');

        expect(newLightBtn.getAttribute('aria-pressed')).toBe('true');
        expect(newIndigoBtn.getAttribute('aria-pressed')).toBe('true');
        expect(newCheck.classList.contains('opacity-0')).toBe(false);
    });

    it('switches navigation layout, persists in cookies and localStorage, and updates UI controls', () => {
        createEnvironment();
        window.eval(scriptSource);

        expect(window.ThemeManager.getState().layout).toBe('classic');
        expect(document.querySelector('button[data-theme-layout="classic"]').getAttribute('aria-pressed')).toBe('true');
        expect(document.querySelector('button[data-theme-layout="sidebar"]').getAttribute('aria-pressed')).toBe('false');

        window.ThemeManager.applyLayout('sidebar', { skipReload: true });

        expect(window.ThemeManager.getState().layout).toBe('sidebar');
        expect(window.localStorage.getItem('forum_layout_mode')).toBe('sidebar');
        expect(window.localStorage.getItem('layout_mode')).toBe('sidebar');
        expect(document.cookie).toContain('forum_layout_mode=sidebar');
        expect(document.cookie).toContain('layout_mode=sidebar');
        expect(document.querySelector('button[data-theme-layout="sidebar"]').getAttribute('aria-pressed')).toBe('true');
        expect(document.querySelector('button[data-theme-layout="classic"]').getAttribute('aria-pressed')).toBe('false');

        window.ThemeManager.applyLayout('classic', { skipReload: true });
        expect(window.ThemeManager.getState().layout).toBe('classic');
        expect(document.cookie).toContain('forum_layout_mode=classic');

        expect(window.ThemeManager.applyLayout('header', { skipReload: true })).toBe(false);

        const maliciousResult = window.ThemeManager.applyLayout('<script>alert("xss")</script>', { skipReload: true });
        expect(maliciousResult).toBe(false);
        expect(window.ThemeManager.getState().layout).toBe('classic');
    });

    it('persists theme mode and accent into cookies alongside localStorage', () => {
        createEnvironment();
        window.eval(scriptSource);

        window.ThemeManager.apply({ mode: 'light', accent: 'indigo' });

        expect(document.cookie).toContain('theme_mode=light');
        expect(document.cookie).toContain('theme_accent=indigo');
        expect(window.localStorage.getItem('theme_mode')).toBe('light');
        expect(window.localStorage.getItem('theme_accent')).toBe('indigo');
    });

    it('delegates click on layout buttons to applyLayout', () => {
        createEnvironment();
        window.eval(scriptSource);

        const sidebarBtn = document.querySelector('button[data-theme-layout="sidebar"]');
        sidebarBtn.click();

        expect(window.ThemeManager.getState().layout).toBe('sidebar');
        expect(document.cookie).toContain('forum_layout_mode=sidebar');
    });

    it('does not send save request when saveUrl is empty or not configured', async () => {
        vi.useFakeTimers();
        createEnvironment({ userId: '42' });
        document.getElementById('theme-preferences-form')?.remove();
        delete window.__appConfig;
        window.eval(scriptSource);

        window.ThemeManager.apply({ mode: 'light' });
        await vi.advanceTimersByTimeAsync(500);

        expect(window.fetch).not.toHaveBeenCalled();
    });

    it('resolves saveUrl from meta app-config when window.__appConfig is not initialized', async () => {
        vi.useFakeTimers();
        createEnvironment({ userId: '42' });
        document.getElementById('theme-preferences-form')?.remove();
        delete window.__appConfig;
        const meta = document.createElement('meta');
        meta.name = 'app-config';
        meta.content = JSON.stringify({
            api: {
                themePreferences: '/api/v1/user/theme-preferences'
            }
        });
        document.head.appendChild(meta);

        window.eval(scriptSource);

        window.ThemeManager.apply({ mode: 'light' });
        await vi.advanceTimersByTimeAsync(500);

        expect(window.fetch).toHaveBeenCalledWith(
            '/api/v1/user/theme-preferences',
            expect.objectContaining({ method: 'PUT' })
        );
    });
});


