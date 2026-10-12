import { afterEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

describe('DataSaver comprehensive media capture', () => {
    const source = readFileSync(resolve(__dirname, '../../public/assets/js/data-saver.js'), 'utf8');

    afterEach(() => {
        vi.restoreAllMocks();
    });

    function createDom(html) {
        const dom = new JSDOM(`<!doctype html><html><body><main>${html}</main></body></html>`, {
            url: 'https://example.test',
            runScripts: 'outside-only',
            virtualConsole: new VirtualConsole()
        });
        const storage = new Map([['data_saver_level', 'high']]);
        Object.defineProperty(dom.window, 'localStorage', {
            value: {
                getItem: vi.fn(key => storage.get(key) || null),
                setItem: vi.fn((key, value) => storage.set(key, String(value)))
            },
            configurable: true
        });
        dom.window.DataSaverI18n = {
            image_load_tooltip: 'Görseli Yükle',
            media_label: 'Görsel'
        };
        dom.window.eval(source);
        dom.window.document.dispatchEvent(new dom.window.Event('DOMContentLoaded'));
        return dom;
    }

    it('captures generic and responsive images without relying on page-specific classes', () => {
        const dom = createDom('<picture><source srcset="/wide.webp 1x, /wide-2x.webp 2x"><img id="plain" src="/plain.jpg" srcset="/plain-2x.jpg 2x" sizes="100vw" alt="Plain"></picture>');
        const image = dom.window.document.querySelector('#plain');
        const sourceElement = dom.window.document.querySelector('source');

        expect(image.hasAttribute('src')).toBe(false);
        expect(image.hasAttribute('srcset')).toBe(false);
        expect(image.dataset.originalSrc).toBe('/plain.jpg');
        expect(image.dataset.originalSrcset).toBe('/plain-2x.jpg 2x');
        expect(sourceElement.hasAttribute('srcset')).toBe(false);
        expect(sourceElement.dataset.saverOriginalSrcset).toContain('/wide.webp');
    });

    it('captures images appended after initialization', async () => {
        const dom = createDom('<section id="stream"></section>');
        const image = dom.window.document.createElement('img');
        image.src = 'https://example.test/dynamic.jpg';
        dom.window.document.querySelector('#stream').appendChild(image);

        await Promise.resolve();
        await Promise.resolve();

        expect(image.hasAttribute('src')).toBe(false);
        expect(image.dataset.originalSrc).toBe('https://example.test/dynamic.jpg');
        expect(image.dataset.dataSaverAdapted).toBe('1');
    });

    it('respects only explicit data saver exemptions', () => {
        const dom = createDom('<div data-no-data-saver><img id="essential" src="/essential.svg"></div><img id="captured" src="/avatar.png" class="sidebar-user-avatar-img">');

        expect(dom.window.document.querySelector('#essential').getAttribute('src')).toBe('/essential.svg');
        expect(dom.window.document.querySelector('#captured').hasAttribute('src')).toBe(false);
    });

    it('releases high-mode placeholders into controlled lazy loading when level is lowered', () => {
        const dom = createDom('<div data-user-avatar><span data-avatar-fallback>AB</span><img id="avatar" src="/avatar.jpg" data-avatar-img></div><img id="content" src="/content.jpg">');
        const avatar = dom.window.document.querySelector('#avatar');
        const content = dom.window.document.querySelector('#content');

        expect(dom.window.document.querySelectorAll('.data-saver-image-card').length).toBeGreaterThan(0);
        dom.window.DataSaver.setLevel('medium');
        expect(avatar.getAttribute('src')).toContain('/avatar.jpg');
        expect(avatar.closest('[data-user-avatar]').hasAttribute('data-saver-avatar-deferred')).toBe(false);

        dom.window.DataSaver.setLevel('low');
        expect(content.getAttribute('src')).toContain('/content.jpg');
        expect(dom.window.document.querySelector('.data-saver-image-card')).toBeNull();
    });
});
