import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

describe('DataSaver Category Media & Responsive Customizer Backdrop Tests', () => {
    const dataSaverSource = readFileSync(
        resolve(__dirname, '../../public/assets/js/data-saver.js'),
        'utf8'
    );
    const customizerSource = readFileSync(
        resolve(__dirname, '../../resources/assets/js/theme-customizer.js'),
        'utf8'
    );
    const customizerCss = readFileSync(
        resolve(__dirname, '../../themes/default/assets/css/components/customizer/theme-panel-and-tabs.css'),
        'utf8'
    );
    const categoryHeaderCss = readFileSync(
        resolve(__dirname, '../../themes/default/assets/css/forum/search/category-header.css'),
        'utf8'
    );
    const categoryCardCss = readFileSync(
        resolve(__dirname, '../../themes/default/assets/css/forum/category-cards/category-grid-and-card.css'),
        'utf8'
    );

    let dom;
    let window;
    let document;

    const setupDataSaverDom = (initialLevel = 'high') => {
        const html = `
            <!doctype html>
            <html lang="tr">
            <body>
                <div data-data-saver-container data-image-load-tooltip="Resmi yükle" data-media-label="Medya"></div>
                <span data-saver-blocked-counter data-template=":count engellendi" class="hidden"></span>

                <!-- Category Header with Banner -->
                <div class="category-header-card category-header-card--with-banner">
                    <img src="https://example.test/banner.jpg" alt="" class="category-header__banner-image" fetchpriority="high">
                    <div class="category-header__banner-overlay" aria-hidden="true"></div>
                    <div class="category-header__content">
                        <div class="category-header__left">
                            <div class="category-header__icon-box">
                                <img src="https://example.test/cat-thumb.png" alt="Test Kategori" class="category-header__thumbnail">
                                <span class="category-header__fallback-icon" aria-hidden="true"><i class="fa-solid fa-folder"></i></span>
                            </div>
                            <div class="category-header__meta">
                                <h1 class="category-header__title">Test Kategori</h1>
                                <p class="category-header__desc">Açıklama</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Category Grid Cards -->
                <div class="category-grid">
                    <div class="category-card" data-href="/categories/1">
                        <div class="category-card__inner">
                            <div class="category-card__icon">
                                <img src="https://example.test/cat-card.png" alt="Oyunlar" class="category-card__image">
                                <span class="category-card__fallback-icon" aria-hidden="true"><i class="fa-solid fa-gamepad"></i></span>
                            </div>
                            <div class="category-card__content">
                                <h3 class="category-card__title">Oyunlar</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </body>
            </html>
        `;

        const virtualConsole = new VirtualConsole();
        virtualConsole.sendTo(console, { omitJSDOMErrors: true });

        dom = new JSDOM(html, {
            url: 'https://forum.example.test/categories/1',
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

    afterEach(() => {
        if (window) window.close();
    });

    describe('DataSaver Category Media Support', () => {
        it('defers category card icon and loads it upon clicking the icon box', () => {
            setupDataSaverDom('high');

            const cardIcon = document.querySelector('.category-card__icon');
            const cardImg = cardIcon.querySelector('.category-card__image');
            const fallback = cardIcon.querySelector('.category-card__fallback-icon');

            expect(cardIcon.hasAttribute('data-saver-category-deferred')).toBe(true);
            expect(cardIcon.getAttribute('role')).toBe('button');
            expect(cardImg.hasAttribute('src')).toBe(false);
            expect(cardImg.dataset.originalSrc).toBe('https://example.test/cat-card.png');
            expect(fallback.classList.contains('hidden')).toBe(false);

            cardIcon.dispatchEvent(new window.MouseEvent('click', { bubbles: true, cancelable: true }));

            expect(cardIcon.hasAttribute('data-saver-category-deferred')).toBe(false);
            expect(cardImg.src).toBe('https://example.test/cat-card.png');
            expect(cardImg.classList.contains('is-loaded')).toBe(true);
            expect(fallback.classList.contains('hidden')).toBe(true);
        });

        it('defers category header thumbnail and loads upon clicking the icon box', () => {
            setupDataSaverDom('high');

            const headerIconBox = document.querySelector('.category-header__icon-box');
            const thumbImg = headerIconBox.querySelector('.category-header__thumbnail');
            const fallback = headerIconBox.querySelector('.category-header__fallback-icon');

            expect(headerIconBox.hasAttribute('data-saver-category-deferred')).toBe(true);
            expect(thumbImg.hasAttribute('src')).toBe(false);
            expect(thumbImg.dataset.originalSrc).toBe('https://example.test/cat-thumb.png');
            expect(fallback.classList.contains('hidden')).toBe(false);

            headerIconBox.dispatchEvent(new window.MouseEvent('click', { bubbles: true, cancelable: true }));

            expect(headerIconBox.hasAttribute('data-saver-category-deferred')).toBe(false);
            expect(thumbImg.src).toBe('https://example.test/cat-thumb.png');
            expect(thumbImg.classList.contains('is-loaded')).toBe(true);
            expect(fallback.classList.contains('hidden')).toBe(true);
        });

        it('creates a placeholder card for the category banner and loads it on click', () => {
            setupDataSaverDom('high');

            const headerCard = document.querySelector('.category-header-card');
            const bannerImg = headerCard.querySelector('.category-header__banner-image');
            const placeholderCard = headerCard.querySelector('.data-saver-image-card');

            expect(placeholderCard).not.toBeNull();
            expect(bannerImg.hasAttribute('src')).toBe(false);
            expect(bannerImg.dataset.originalSrc).toBe('https://example.test/banner.jpg');

            placeholderCard.dispatchEvent(new window.MouseEvent('click', { bubbles: true, cancelable: true }));

            expect(headerCard.querySelector('.data-saver-image-card')).toBeNull();
            expect(bannerImg.src).toBe('https://example.test/banner.jpg');
            expect(bannerImg.classList.contains('is-loaded')).toBe(true);
            expect(headerCard.classList.contains('is-banner-loaded')).toBe(true);
        });

        it('restores all category elements cleanly when switching DataSaver to off', () => {
            setupDataSaverDom('high');

            const cardIcon = document.querySelector('.category-card__icon');
            expect(cardIcon.hasAttribute('data-saver-category-deferred')).toBe(true);

            window.DataSaver.setLevel('off');

            expect(cardIcon.hasAttribute('data-saver-category-deferred')).toBe(false);
            const cardImg = cardIcon.querySelector('.category-card__image');
            expect(cardImg.src).toBe('https://example.test/cat-card.png');

            const bannerImg = document.querySelector('.category-header__banner-image');
            expect(bannerImg.src).toBe('https://example.test/banner.jpg');
            expect(document.querySelector('.category-header-card > .data-saver-image-card')).toBeNull();
        });
    });

    describe('CSS Rules Verification for Category Images', () => {
        it('includes loaded and deferred rules in category-header.css', () => {
            expect(categoryHeaderCss).toContain('.category-header-card > .data-saver-image-card');
            expect(categoryHeaderCss).toContain('.category-header__icon-box[data-saver-category-deferred="1"]');
            expect(categoryHeaderCss).toContain('.category-header__thumbnail.is-loaded');
            expect(categoryHeaderCss).toContain('.category-header__banner-image.is-loaded');
            expect(categoryHeaderCss).toContain('.category-header-card--with-banner.is-banner-loaded');
        });

        it('includes loaded and deferred rules in category-grid-and-card.css', () => {
            expect(categoryCardCss).toContain('.category-card__icon[data-saver-category-deferred="1"]');
            expect(categoryCardCss).toContain('.category-card__image.is-loaded');
            expect(categoryCardCss).toContain('.category-card__icon.is-loaded .category-card__fallback-icon');
        });
    });

    describe('Theme Customizer Backdrop Responsive Behavior', () => {
        const setupCustomizerDom = (width = 1024) => {
            const html = `
                <!doctype html>
                <html>
                <body>
                    <button type="button" id="theme-customizer-toggle" data-theme-customizer-toggle aria-expanded="false"></button>
                    <div id="theme-customizer-panel" data-theme-customizer-panel class="theme-customizer-panel hidden">
                        <button type="button" data-theme-reset>Reset</button>
                    </div>
                </body>
                </html>
            `;
            dom = new JSDOM(html, {
                url: 'https://forum.example.test',
                runScripts: 'outside-only',
            });
            window = dom.window;
            document = window.document;
            window.innerWidth = width;
            window.eval(customizerSource);
        };

        it('does NOT create backdrop overlay when opening on desktop screens (>768px)', () => {
            setupCustomizerDom(1024);

            const toggleBtn = document.getElementById('theme-customizer-toggle');
            toggleBtn.click();

            const panel = document.getElementById('theme-customizer-panel');
            expect(panel.classList.contains('hidden')).toBe(false);

            const backdrop = document.querySelector('.theme-customizer-backdrop');
            expect(backdrop).toBeNull();
        });

        it('creates backdrop overlay when opening on mobile screens (<=768px)', () => {
            setupCustomizerDom(480);

            const toggleBtn = document.getElementById('theme-customizer-toggle');
            toggleBtn.click();

            const panel = document.getElementById('theme-customizer-panel');
            expect(panel.classList.contains('hidden')).toBe(false);

            const backdrop = document.querySelector('.theme-customizer-backdrop');
            expect(backdrop).not.toBeNull();

            backdrop.click();
            expect(panel.classList.contains('hidden')).toBe(true);
            expect(document.querySelector('.theme-customizer-backdrop')).toBeNull();
        });

        it('has CSS display: none by default and display: block only under max-width: 768px', () => {
            expect(customizerCss).toMatch(/\.theme-customizer-backdrop\s*\{[^}]*display:\s*none;/);
            expect(customizerCss).toMatch(/@media\s*\(max-width:\s*768px\)[\s\S]*?\.theme-customizer-backdrop\s*\{[^}]*display:\s*block;/);
        });
    });
});
