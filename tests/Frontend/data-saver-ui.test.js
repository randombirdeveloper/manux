import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

describe('DataSaver UI and ThemeManager Integration', () => {
    const dataSaverSource = readFileSync(
        resolve(__dirname, '../../public/assets/js/data-saver.js'),
        'utf8'
    );
    const themeCustomizerSource = readFileSync(
        resolve(__dirname, '../../public/assets/js/theme-customizer.js'),
        'utf8'
    );

    let dom;
    let window;
    let document;
    let root;

    const createEnvironment = () => {
        const html = `
            <!doctype html>
            <html class="dark" data-theme="dark" data-theme-mode="dark">
            <head>
                <meta name="user-id" content="1">
            </head>
            <body>
                <select id="data-saver-level-select" name="data_saver_level">
                    <option value="off">Off</option>
                    <option value="low">Low</option>
                    <option value="medium">Medium</option>
                    <option value="high">High</option>
                    <option value="auto">Auto</option>
                </select>
                <span id="data-saver-effective-badge" class="badge"></span>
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

        const store = new Map();
        Object.defineProperty(window, 'localStorage', {
            value: {
                getItem: vi.fn((key) => store.get(key) || null),
                setItem: vi.fn((key, val) => store.set(key, String(val))),
                removeItem: vi.fn((key) => store.delete(key)),
                clear: vi.fn(() => store.clear())
            },
            configurable: true
        });

        window.eval(dataSaverSource);
        window.eval(themeCustomizerSource);
    };

    beforeEach(() => {
        createEnvironment();
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('changes DataSaver level when select element emits change', () => {
        const select = document.querySelector('#data-saver-level-select');
        select.value = 'high';
        select.dispatchEvent(new window.Event('change', { bubbles: true }));

        expect(window.DataSaver.getRawLevel()).toBe('high');
        expect(root.classList.contains('data-saver-high')).toBe(true);
    });

    it('syncControls synchronizes data saver select value from DataSaver state', () => {
        window.DataSaver.setLevel('medium');

        const select = document.querySelector('#data-saver-level-select');
        select.value = 'off';

        window.ThemeManager.syncControls(document);
        expect(select.value).toBe('medium');
    });

    it('exposes on and off methods on ThemeManager and emits modeChange', () => {
        expect(typeof window.ThemeManager.on).toBe('function');
        expect(typeof window.ThemeManager.off).toBe('function');

        const listener = vi.fn();
        window.ThemeManager.on('modeChange', listener);

        window.ThemeManager.apply({ mode: 'light' });

        expect(listener).toHaveBeenCalledWith(expect.objectContaining({ mode: 'light' }));

        window.ThemeManager.off('modeChange', listener);
        window.ThemeManager.apply({ mode: 'midnight' });

        expect(listener).toHaveBeenCalledTimes(1);
    });
});
