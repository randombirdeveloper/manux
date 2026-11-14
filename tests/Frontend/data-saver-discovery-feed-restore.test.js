import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

describe('DataSaver Discovery Feed Dynamic Media Restoration', () => {
    const dataSaverSource = readFileSync(
        resolve(__dirname, '../../public/assets/js/data-saver.js'),
        'utf8'
    );

    let dom;
    let window;
    let document;

    const createEnvironment = (initialLevel = 'off') => {
        const html = `
            <!doctype html>
            <html lang="tr">
            <head>
                <script id="data-saver-i18n" type="application/json">{"image_load_tooltip":"Resmi Yükle","media_label":"Görsel"}</script>
            </head>
            <body>
                <div id="discovery-feed-container" class="discovery-page__feed"></div>
            </body>
            </html>
        `;

        const virtualConsole = new VirtualConsole();
        virtualConsole.sendTo(console, { omitJSDOMErrors: true });

        dom = new JSDOM(html, {
            url: 'https://forum.example.test/discover',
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

        window.eval(dataSaverSource);
        document.dispatchEvent(new window.Event('DOMContentLoaded'));
    };

    beforeEach(() => {
        createEnvironment('off');
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('restores data-src to src immediately when feed cards are appended in off mode', () => {
        const container = document.getElementById('discovery-feed-container');
        expect(container).not.toBeNull();

        const card = document.createElement('article');
        card.className = 'feed-card feed-card--blog';
        card.innerHTML = `
            <div class="feed-card__header">
                <a href="/user/1" class="feed-card__avatar-link user-avatar-wrap">
                    <img data-src="/assets/images/default-avatar.png" alt="admin" class="feed-card__avatar user-avatar-img data-saver-media" />
                </a>
            </div>
            <div class="feed-card__cover-wrap">
                <img data-src="/assets/images/community/categories/jujutsu-kaisen-banner.webp" alt="Demon Slayer" class="feed-card__cover data-saver-media" />
            </div>
        `;

        container.appendChild(card);
        window.DataSaver.processContainer(container);

        const avatarImg = container.querySelector('.feed-card__avatar');
        const coverImg = container.querySelector('.feed-card__cover');

        expect(avatarImg.getAttribute('src')).toBe('/assets/images/default-avatar.png');
        expect(avatarImg.hasAttribute('data-src')).toBe(false);
        expect(avatarImg.classList.contains('is-loaded')).toBe(true);

        expect(coverImg.getAttribute('src')).toBe('/assets/images/community/categories/jujutsu-kaisen-banner.webp');
        expect(coverImg.hasAttribute('data-src')).toBe(false);
        expect(coverImg.classList.contains('is-loaded')).toBe(true);
    });

    it('allows direct img.src setter without interception when data saver is off', () => {
        const img = document.createElement('img');
        document.body.appendChild(img);

        img.src = 'https://example.com/test-direct.png';

        expect(img.getAttribute('src')).toBe('https://example.com/test-direct.png');
        expect(img.dataset.originalSrc).toBeUndefined();
    });

    it('adapts feed cover images and creates placeholder cards in high mode', () => {
        window.DataSaver.setLevel('high');

        const container = document.getElementById('discovery-feed-container');
        const card = document.createElement('article');
        card.className = 'feed-card feed-card--blog';
        card.innerHTML = `
            <div class="feed-card__cover-wrap">
                <img data-src="/assets/images/community/categories/jujutsu-kaisen-banner.webp" alt="Demon Slayer" class="feed-card__cover data-saver-media" />
            </div>
        `;

        container.appendChild(card);
        window.DataSaver.processContainer(container);

        const coverImg = container.querySelector('.feed-card__cover');
        expect(coverImg.classList.contains('hidden')).toBe(true);
        expect(coverImg.dataset.dataSaverAdapted).toBe('1');

        const placeholderCard = container.querySelector('.data-saver-image-card');
        expect(placeholderCard).not.toBeNull();
        expect(placeholderCard.textContent).toContain('Demon Slayer');

        const loadBtn = placeholderCard.querySelector('.btn-load-single-image');
        expect(loadBtn).not.toBeNull();
        loadBtn.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));

        expect(coverImg.classList.contains('hidden')).toBe(false);
        expect(coverImg.getAttribute('src')).toBe('/assets/images/community/categories/jujutsu-kaisen-banner.webp');
    });
});

