import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

describe('DataSaver Linked Images, Flag Fallback and Avatar Fallback Unification', () => {
    const scriptSource = readFileSync(
        resolve(__dirname, '../../public/assets/js/data-saver.js'),
        'utf8'
    );

    let dom;
    let window;
    let document;

    const createEnvironment = (initialLevel = 'high') => {
        const html = `
            <!doctype html>
            <html lang="tr">
            <body>
                <div class="user-avatar-wrap" data-user-avatar>
                    <div class="user-avatar-fallback avatar-fallback" data-avatar-fallback aria-hidden="true">SY</div>
                    <img data-src="https://example.test/avatars/syrox.png" alt="Syrox" class="user-avatar-img avatar" data-media-type="avatar" />
                </div>

                <a href="/profile/syrox" id="avatar-link" class="avatar-link">
                    <div class="user-avatar-wrap" data-user-avatar>
                        <div class="user-avatar-fallback avatar-fallback" data-avatar-fallback aria-hidden="true">JD</div>
                        <img data-src="https://example.test/avatars/johndoe.png" alt="John Doe" class="user-avatar-img avatar" data-media-type="avatar" />
                    </div>
                </a>

                <div class="language-selection-area">
                    <a href="?lang=en" class="lang-btn language-selection-btn" id="lang-en-btn">
                        <img data-src="https://example.test/flags/en.svg" alt="EN" class="lang-btn__flag" width="16" height="12" />
                        <span class="lang-text">English</span>
                    </a>
                </div>

                <a href="/external-page" id="post-img-link">
                    <div class="post-content">
                        <img data-src="https://example.test/photos/banner.jpg" alt="Banner Photo" class="post-image" />
                    </div>
                </a>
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

        const storageStore = new Map([['data_saver_level', initialLevel]]);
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
        createEnvironment('high');
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('merges avatar with existing fallback and does not create duplicate card', () => {
        const wrap = document.querySelector('.user-avatar-wrap');
        expect(wrap).not.toBeNull();
        expect(wrap.hasAttribute('data-saver-avatar-deferred')).toBe(true);

        const extraCard = wrap.querySelector('.data-saver-image-card');
        expect(extraCard).toBeNull();

        const fallback = wrap.querySelector('[data-avatar-fallback]');
        expect(fallback.classList.contains('hidden')).toBe(false);
        expect(fallback.textContent).toBe('SY');

        const img = wrap.querySelector('img');
        expect(img.classList.contains('hidden')).toBe(true);
        expect(img.dataset.originalSrc).toBe('https://example.test/avatars/syrox.png');

        wrap.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));

        expect(wrap.hasAttribute('data-saver-avatar-deferred')).toBe(false);
        expect(img.classList.contains('hidden')).toBe(false);
        expect(img.src).toBe('https://example.test/avatars/syrox.png');
    });

    it('prevents default link navigation on first click on linked avatar placeholder, but loads image', () => {
        const link = document.querySelector('#avatar-link');
        const wrap = link.querySelector('.user-avatar-wrap');
        const img = link.querySelector('img');

        let linkNavigated = false;
        link.addEventListener('click', (e) => {
            if (!e.defaultPrevented) {
                linkNavigated = true;
            }
        });

        const clickEvent = new window.MouseEvent('click', { bubbles: true, cancelable: true });
        wrap.dispatchEvent(clickEvent);

        expect(clickEvent.defaultPrevented).toBe(true);
        expect(linkNavigated).toBe(false);
        expect(img.classList.contains('hidden')).toBe(false);
        expect(img.src).toBe('https://example.test/avatars/johndoe.png');
        expect(wrap.hasAttribute('data-saver-avatar-deferred')).toBe(false);

        const secondClick = new window.MouseEvent('click', { bubbles: true, cancelable: true });
        link.dispatchEvent(secondClick);

        expect(linkNavigated).toBe(true);
    });

    it('intercepts click on flag image placeholder in footer and prevents link navigation on first click', () => {
        const langBtn = document.querySelector('#lang-en-btn');
        const flagCard = langBtn.querySelector('.data-saver-image-card');
        const img = langBtn.querySelector('img');

        expect(flagCard).not.toBeNull();

        let linkNavigated = false;
        langBtn.addEventListener('click', (e) => {
            if (!e.defaultPrevented) {
                linkNavigated = true;
            }
        });

        const clickEvent = new window.MouseEvent('click', { bubbles: true, cancelable: true });
        flagCard.dispatchEvent(clickEvent);

        expect(clickEvent.defaultPrevented).toBe(true);
        expect(linkNavigated).toBe(false);
        expect(img.classList.contains('hidden')).toBe(false);
        expect(img.src).toBe('https://example.test/flags/en.svg');

        const secondClick = new window.MouseEvent('click', { bubbles: true, cancelable: true });
        langBtn.dispatchEvent(secondClick);

        expect(linkNavigated).toBe(true);
    });

    it('allows immediate language link navigation when clicking on text span instead of flag placeholder', () => {
        const langBtn = document.querySelector('#lang-en-btn');
        const textSpan = langBtn.querySelector('.lang-text');

        let linkNavigated = false;
        langBtn.addEventListener('click', (e) => {
            if (!e.defaultPrevented) {
                linkNavigated = true;
            }
        });

        const clickEvent = new window.MouseEvent('click', { bubbles: true, cancelable: true });
        textSpan.dispatchEvent(clickEvent);

        expect(linkNavigated).toBe(true);
    });

    it('supports keyboard Enter and Space to trigger image loading on placeholders', () => {
        const wrap = document.querySelector('.user-avatar-wrap');
        const img = wrap.querySelector('img');

        const enterEvent = new window.KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true });
        wrap.dispatchEvent(enterEvent);

        expect(enterEvent.defaultPrevented).toBe(true);
        expect(img.classList.contains('hidden')).toBe(false);
        expect(img.src).toBe('https://example.test/avatars/syrox.png');
    });

    it('does not re-block manually loaded image on subsequent refreshMedia calls', () => {
        const wrap = document.querySelector('.user-avatar-wrap');
        const img = wrap.querySelector('img');

        wrap.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));
        expect(img.classList.contains('hidden')).toBe(false);

        window.DataSaver.refreshMedia(document);

        expect(img.classList.contains('hidden')).toBe(false);
        expect(wrap.hasAttribute('data-saver-avatar-deferred')).toBe(false);
        expect(wrap.querySelector('.data-saver-image-card')).toBeNull();
    });
});
