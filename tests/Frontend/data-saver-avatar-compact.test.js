import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

describe('DataSaver Avatar Compact Placement & Zero Nick Overlap Test', () => {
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
                <div class="discussion-list">
                    <article class="discussion-row" data-thread-id="101">
                        <div class="discussion-row__avatar-col">
                            <img data-src="https://example.test/uploads/avatars/admin.png" alt="admin" class="discussion-row__avatar avatar" data-media-type="avatar" />
                        </div>
                        <div class="discussion-row__main">
                            <div class="discussion-row__header">
                                <span class="badge badge--primary">Sabitlendi</span>
                                <h3 class="discussion-row__title"><a href="/threads/101">Test Thread</a></h3>
                            </div>
                            <div class="discussion-row__meta">
                                <span class="discussion-row__author">admin</span>
                            </div>
                        </div>
                    </article>
                </div>
            </body>
            </html>
        `;

        const virtualConsole = new VirtualConsole();
        virtualConsole.sendTo(console, { omitJSDOMErrors: true });

        dom = new JSDOM(html, {
            url: 'https://forum.example.test/threads',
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
        window.DataSaverI18n = {
            image_load_tooltip: 'Görseli Yükle',
            media_label: 'Görsel'
        };

        window.eval(scriptSource);
        document.dispatchEvent(new window.Event('DOMContentLoaded'));
    };

    beforeEach(() => {
        createEnvironment('high');
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('adapts discussion row avatar into a compact avatar card with zero nickname text', () => {
        const avatarCol = document.querySelector('.discussion-row__avatar-col');
        expect(avatarCol).not.toBeNull();

        const card = avatarCol.querySelector('.data-saver-image-card');
        expect(card).not.toBeNull();
        expect(card.classList.contains('data-saver-image-card--avatar')).toBe(true);
        expect(card.classList.contains('data-saver-image-card--media')).toBe(false);

        const visibleNick = Array.from(card.querySelectorAll('span:not(.data-saver-tooltip):not(.sr-only)'));
        expect(visibleNick.length).toBe(0);

        const tooltip = card.querySelector('.data-saver-tooltip');
        expect(tooltip).not.toBeNull();
        expect(tooltip.textContent).toBe('Görseli Yükle');

        const userIcon = card.querySelector('i.fa-user');
        expect(userIcon).not.toBeNull();
    });

    it('loads avatar on click and replaces placeholder with img element', () => {
        const avatarCol = document.querySelector('.discussion-row__avatar-col');
        const card = avatarCol.querySelector('.data-saver-image-card');
        const img = avatarCol.querySelector('img');

        expect(img.classList.contains('hidden')).toBe(true);

        card.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));

        expect(avatarCol.querySelector('.data-saver-image-card')).toBeNull();
        expect(img.classList.contains('hidden')).toBe(false);
        expect(img.src).toBe('https://example.test/uploads/avatars/admin.png');
    });

    it('adapts welcome hero card member avatar into compact avatar card', () => {
        const heroSection = document.createElement('section');
        heroSection.className = 'hero-card hero-card--member';
        heroSection.innerHTML = `
            <div class="hero-card__body hero-card__body--compact">
                <div class="hero-card__lead">
                    <div class="hero-card__avatar-wrap">
                        <img data-src="https://example.test/avatars/user.png" alt="user" class="hero-card__avatar user-avatar-img" data-media-type="avatar" />
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(heroSection);

        document.dispatchEvent(new window.Event('DOMContentLoaded'));

        const wrap = heroSection.querySelector('.hero-card__avatar-wrap');
        const card = wrap.querySelector('.data-saver-image-card');
        expect(card).not.toBeNull();
        expect(card.classList.contains('data-saver-image-card--avatar')).toBe(true);
    });
});
