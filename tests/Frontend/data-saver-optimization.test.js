import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

describe('DataSaverPlugin Frontend Optimization', () => {
    const scriptSource = readFileSync(
        resolve(__dirname, '../../public/assets/js/data-saver.js'),
        'utf8'
    );

    let dom;
    let window;
    let document;
    let root;

    const createEnvironment = (initialStorage = {}) => {
        const html = `
            <!doctype html>
            <html class="dark">
            <head></head>
            <body>
                <div class="thread-posts">
                    <div class="post-content">
                        <img src="https://example.com/anime-hero.jpg" alt="Sung Jinwoo Splash" />
                    </div>
                    <div class="animate-spin" style="animation-play-state: running;">Loading</div>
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

        const storageStore = new Map(Object.entries(initialStorage));
        const mockStorage = {
            getItem: vi.fn((key) => (storageStore.has(key) ? storageStore.get(key) : null)),
            setItem: vi.fn((key, value) => { storageStore.set(key, String(value)); }),
            removeItem: vi.fn((key) => { storageStore.delete(key); }),
            clear: vi.fn(() => { storageStore.clear(); }),
        };
        Object.defineProperty(window, 'localStorage', { value: mockStorage, configurable: true, writable: true });

        window.eval(scriptSource);
        document.dispatchEvent(new window.Event('DOMContentLoaded'));
    };

    beforeEach(() => {
        createEnvironment();
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('initializes with default off level', () => {
        expect(window.DataSaver).toBeDefined();
        expect(window.DataSaver.getLevel()).toBe('off');
        expect(root.classList.contains('data-saver-high')).toBe(false);
    });

    it('switches to high level and disables transitions and pauses animations', () => {
        const eventSpy = vi.fn();
        window.addEventListener('data-saver-level-changed', eventSpy);

        window.DataSaver.setLevel('high');

        expect(window.DataSaver.getLevel()).toBe('high');
        expect(root.classList.contains('data-saver-high')).toBe(true);
        expect(root.style.getPropertyValue('--transition-fast')).toBe('0s');
        expect(root.style.getPropertyValue('--transition-normal')).toBe('0s');

        const spinEl = document.querySelector('.animate-spin');
        expect(spinEl.style.animationPlayState).toBe('paused');
        expect(eventSpy).toHaveBeenCalled();
    });

    it('adapts post images on medium and high levels and replaces them with cards', () => {
        const img = document.querySelector('.post-content img');
        expect(img.getAttribute('src')).toBe('https://example.com/anime-hero.jpg');

        window.DataSaver.setLevel('medium');

        expect(img.classList.contains('hidden')).toBe(true);
        expect(img.dataset.dataSaverAdapted).toBe('1');
        expect(img.dataset.originalSrc).toBe('https://example.com/anime-hero.jpg');

        const card = document.querySelector('.data-saver-image-card');
        expect(card).not.toBeNull();
        expect(card.textContent).toContain('Sung Jinwoo Splash');

        const loadBtn = card.querySelector('.btn-load-single-image');
        expect(loadBtn).not.toBeNull();

        loadBtn.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));

        expect(img.classList.contains('hidden')).toBe(false);
        expect(img.getAttribute('src')).toBe('https://example.com/anime-hero.jpg');
        expect(document.querySelector('.data-saver-image-card')).toBeNull();
    });

    it('handles auto optimization mode according to network connection', () => {
        Object.defineProperty(window.navigator, 'connection', {
            value: {
                effectiveType: '2g',
                saveData: true,
                addEventListener: vi.fn(),
            },
            configurable: true,
            writable: true
        });

        window.DataSaver.setLevel('auto');
        expect(window.DataSaver.getLevel()).toBe('high');
    });
});
