import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

describe('DataSaver Blog Author Avatar Dynamic Hiding & Restoration', () => {
    const dataSaverSource = readFileSync(
        resolve(__dirname, '../../public/assets/js/data-saver.js'),
        'utf8'
    );
    const avatarFallbackSource = readFileSync(
        resolve(__dirname, '../../themes/default/assets/js/common/avatar-fallback.js'),
        'utf8'
    );

    let dom;
    let window;
    let document;

    const createEnvironment = (initialLevel = 'off') => {
        const html = `
            <!doctype html>
            <html lang="tr">
            <body>
                <div class="blog-page">
                    <div class="blog-hero-slider-wrap" data-blog-hero="true">
                        <div class="blog-hero-slide">
                            <div class="blog-hero-slide__meta">
                                <div class="blog-hero-slide__author">
                                    <div class="user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center select-none flex-shrink-0 user-avatar-wrap--circle" data-user-avatar data-avatar-size="32">
                                        <div class="user-avatar-fallback avatar-fallback avatar-fallback--palette-2 absolute inset-0 flex items-center justify-center font-bold" data-avatar-fallback aria-hidden="true">HA</div>
                                        <img src="https://example.test/avatars/hero-author.png" alt="Hero Author" class="user-avatar-img w-full h-full object-cover absolute inset-0 opacity-0 transition-opacity duration-200" data-avatar-img />
                                    </div>
                                    <span class="blog-hero-slide__author-name">Hero Author</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="blog-cards-grid">
                        <article class="blog-card" data-post-id="1">
                            <a href="/blog/post-1" class="blog-card__cover-link">
                                <img src="https://example.test/covers/cover-1.jpg" alt="Post 1" class="blog-card__cover" data-cover-img />
                            </a>
                            <div class="blog-card__body">
                                <h2 class="blog-card__title">Post 1</h2>
                                <div class="blog-card__footer">
                                    <div class="blog-card__author">
                                        <div class="user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center select-none flex-shrink-0 user-avatar-wrap--circle" data-user-avatar data-avatar-size="28">
                                            <div class="user-avatar-fallback avatar-fallback avatar-fallback--palette-4 absolute inset-0 flex items-center justify-center font-bold" data-avatar-fallback aria-hidden="true">JD</div>
                                            <img src="https://example.test/avatars/johndoe.png" alt="John Doe" class="user-avatar-img w-full h-full object-cover absolute inset-0 opacity-0 transition-opacity duration-200" data-avatar-img />
                                        </div>
                                        <span class="blog-card__author-name">John Doe</span>
                                    </div>
                                </div>
                            </div>
                        </article>

                        <article class="blog-card" data-post-id="2">
                            <div class="blog-card__body">
                                <div class="blog-card__footer">
                                    <div class="blog-card__author">
                                        <img src="https://example.test/avatars/standalone.png" alt="Standalone Author" class="blog-card__author-avatar" />
                                        <span class="blog-card__author-name">Standalone Author</span>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>

                    <article class="blog-article">
                        <div class="blog-article__author">
                            <div class="user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center select-none flex-shrink-0 user-avatar-wrap--circle" data-user-avatar data-avatar-size="44">
                                <div class="user-avatar-fallback avatar-fallback avatar-fallback--palette-1 absolute inset-0 flex items-center justify-center font-bold" data-avatar-fallback aria-hidden="true">AA</div>
                                <img src="https://example.test/avatars/article-author.png" alt="Article Author" class="user-avatar-img w-full h-full object-cover absolute inset-0 opacity-0 transition-opacity duration-200" data-avatar-img />
                            </div>
                            <span class="blog-article__author-name">Article Author</span>
                        </div>
                    </article>

                    <section class="blog-comments-section">
                        <div class="blog-comment" id="comment-10">
                            <div class="blog-comment__avatar-wrap">
                                <div class="user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center select-none flex-shrink-0 user-avatar-wrap--circle" data-user-avatar data-avatar-size="36">
                                    <div class="user-avatar-fallback avatar-fallback avatar-fallback--palette-5 absolute inset-0 flex items-center justify-center font-bold" data-avatar-fallback aria-hidden="true">CA</div>
                                    <img src="https://example.test/avatars/comment-author.png" alt="Commenter" class="user-avatar-img w-full h-full object-cover absolute inset-0 opacity-0 transition-opacity duration-200" data-avatar-img />
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </body>
            </html>
        `;

        const virtualConsole = new VirtualConsole();
        virtualConsole.sendTo(console, { omitJSDOMErrors: true });

        dom = new JSDOM(html, {
            url: 'https://forum.example.test/blog',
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
        window.eval(avatarFallbackSource.replace('export function initAvatarFallbacks', 'function initAvatarFallbacks'));
        document.dispatchEvent(new window.Event('DOMContentLoaded'));
    };

    beforeEach(() => {
        createEnvironment('off');
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('dynamically hides blog card author avatars when switching to high mode without page reload', () => {
        const blogCardImg = document.querySelector('.blog-card[data-post-id="1"] img[data-avatar-img]');
        const blogCardWrap = document.querySelector('.blog-card[data-post-id="1"] .user-avatar-wrap');
        const blogCardFallback = document.querySelector('.blog-card[data-post-id="1"] [data-avatar-fallback]');

        blogCardImg.dispatchEvent(new window.Event('load'));
        expect(blogCardImg.classList.contains('is-loaded')).toBe(true);
        expect(blogCardFallback.classList.contains('hidden')).toBe(true);

        window.DataSaver.setLevel('high');

        expect(blogCardWrap.hasAttribute('data-saver-avatar-deferred')).toBe(true);
        expect(blogCardImg.classList.contains('hidden')).toBe(true);
        expect(blogCardImg.classList.contains('is-loaded')).toBe(false);
        expect(blogCardFallback.classList.contains('hidden')).toBe(false);
        expect(blogCardFallback.hasAttribute('aria-hidden')).toBe(false);
        expect(blogCardFallback.textContent).toBe('JD');
    });

    it('dynamically adapts hero slider, article author, and comment author avatars in high mode', () => {
        const heroImg = document.querySelector('.blog-hero-slide img[data-avatar-img]');
        const heroWrap = document.querySelector('.blog-hero-slide .user-avatar-wrap');
        const heroFallback = document.querySelector('.blog-hero-slide [data-avatar-fallback]');

        const articleImg = document.querySelector('.blog-article img[data-avatar-img]');
        const articleWrap = document.querySelector('.blog-article .user-avatar-wrap');
        const articleFallback = document.querySelector('.blog-article [data-avatar-fallback]');

        const commentImg = document.querySelector('.blog-comment img[data-avatar-img]');
        const commentWrap = document.querySelector('.blog-comment .user-avatar-wrap');
        const commentFallback = document.querySelector('.blog-comment [data-avatar-fallback]');

        heroImg.dispatchEvent(new window.Event('load'));
        articleImg.dispatchEvent(new window.Event('load'));
        commentImg.dispatchEvent(new window.Event('load'));

        window.DataSaver.setLevel('high');

        expect(heroWrap.hasAttribute('data-saver-avatar-deferred')).toBe(true);
        expect(heroImg.classList.contains('hidden')).toBe(true);
        expect(heroFallback.classList.contains('hidden')).toBe(false);

        expect(articleWrap.hasAttribute('data-saver-avatar-deferred')).toBe(true);
        expect(articleImg.classList.contains('hidden')).toBe(true);
        expect(articleFallback.classList.contains('hidden')).toBe(false);

        expect(commentWrap.hasAttribute('data-saver-avatar-deferred')).toBe(true);
        expect(commentImg.classList.contains('hidden')).toBe(true);
        expect(commentFallback.classList.contains('hidden')).toBe(false);
    });

    it('adapts standalone author avatar image with card when no user-avatar-wrap exists', () => {
        const standaloneImg = document.querySelector('.blog-card__author-avatar');
        expect(standaloneImg).not.toBeNull();

        window.DataSaver.setLevel('high');

        expect(standaloneImg.classList.contains('hidden')).toBe(true);
        const card = standaloneImg.previousElementSibling;
        expect(card).not.toBeNull();
        expect(card.classList.contains('data-saver-image-card--avatar')).toBe(true);
    });

    it('reveals deferred author avatar upon user click and removes deferred state', () => {
        window.DataSaver.setLevel('high');

        const blogCardWrap = document.querySelector('.blog-card[data-post-id="1"] .user-avatar-wrap');
        const blogCardImg = document.querySelector('.blog-card[data-post-id="1"] img[data-avatar-img]');
        const blogCardFallback = document.querySelector('.blog-card[data-post-id="1"] [data-avatar-fallback]');

        expect(blogCardWrap.hasAttribute('data-saver-avatar-deferred')).toBe(true);
        expect(blogCardImg.classList.contains('hidden')).toBe(true);

        blogCardWrap.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));

        expect(blogCardWrap.hasAttribute('data-saver-avatar-deferred')).toBe(false);
        expect(blogCardImg.classList.contains('hidden')).toBe(false);
        expect(blogCardImg.src).toBe('https://example.test/avatars/johndoe.png');
        expect(blogCardFallback.classList.contains('hidden')).toBe(true);
    });

    it('restores all avatars cleanly when switched back from high to off mode', () => {
        window.DataSaver.setLevel('high');

        const blogCardImg = document.querySelector('.blog-card[data-post-id="1"] img[data-avatar-img]');
        const blogCardWrap = document.querySelector('.blog-card[data-post-id="1"] .user-avatar-wrap');

        expect(blogCardWrap.hasAttribute('data-saver-avatar-deferred')).toBe(true);
        expect(blogCardImg.classList.contains('hidden')).toBe(true);

        window.DataSaver.setLevel('off');

        expect(blogCardWrap.hasAttribute('data-saver-avatar-deferred')).toBe(false);
        expect(blogCardImg.classList.contains('hidden')).toBe(false);
        expect(blogCardImg.src).toBe('https://example.test/avatars/johndoe.png');
    });

    it('handles multiple dynamic transitions off -> high -> off -> high smoothly', () => {
        const blogCardImg = document.querySelector('.blog-card[data-post-id="1"] img[data-avatar-img]');
        const blogCardWrap = document.querySelector('.blog-card[data-post-id="1"] .user-avatar-wrap');

        window.DataSaver.setLevel('high');
        expect(blogCardWrap.hasAttribute('data-saver-avatar-deferred')).toBe(true);
        expect(blogCardImg.classList.contains('hidden')).toBe(true);

        window.DataSaver.setLevel('off');
        expect(blogCardWrap.hasAttribute('data-saver-avatar-deferred')).toBe(false);
        expect(blogCardImg.classList.contains('hidden')).toBe(false);

        window.DataSaver.setLevel('high');
        expect(blogCardWrap.hasAttribute('data-saver-avatar-deferred')).toBe(true);
        expect(blogCardImg.classList.contains('hidden')).toBe(true);
    });
});
