import { describe, it, expect, beforeEach } from 'vitest';
import { initAvatarFallbacks } from '../../themes/default/assets/js/common/avatar-fallback.js';

describe('Blog Cards Cover Fallback', () => {
    beforeEach(() => {
        document.body.innerHTML = `
            <div class="blog-card" id="card-1">
                <a href="/blog/post-1" class="blog-card__cover-link">
                    <img src="https://example.com/broken-cover.jpg" data-cover-img alt="Post 1" />
                </a>
                <div class="blog-card__body">
                    <h2>Post 1</h2>
                </div>
            </div>
            <div class="blog-card" id="card-2">
                <a href="/blog/post-2" class="blog-card__cover-link">
                    <img src="https://example.com/working-cover.jpg" data-cover-img alt="Post 2" />
                </a>
                <div class="blog-card__body">
                    <h2>Post 2</h2>
                </div>
            </div>
            <div class="blog-card" id="card-3">
                <a href="/blog/post-3" class="blog-card__cover-link">
                    <img src="" data-src="https://example.com/deferred-cover.jpg" data-saver-deferred="1" data-cover-img alt="Post 3" />
                </a>
                <div class="blog-card__body">
                    <h2>Post 3</h2>
                </div>
            </div>
        `;
    });

    it('displays dynamic placeholder in cover link on image load error', () => {
        initAvatarFallbacks(document);

        const card = document.querySelector('#card-1');
        const coverLink = card.querySelector('.blog-card__cover-link');
        const img = card.querySelector('img[data-cover-img]');

        img.dispatchEvent(new Event('error'));

        expect(coverLink.style.display).not.toBe('none');
        expect(img.classList.contains('hidden')).toBe(true);
        expect(img.classList.contains('is-error')).toBe(true);
        const placeholder = coverLink.querySelector('.blog-cover-placeholder');
        expect(placeholder).not.toBeNull();
        expect(placeholder.style.display).toBe('flex');
    });

    it('marks image as loaded on successful image load', () => {
        initAvatarFallbacks(document);

        const card = document.querySelector('#card-2');
        const coverLink = card.querySelector('.blog-card__cover-link');
        const img = card.querySelector('img[data-cover-img]');

        img.dispatchEvent(new Event('load'));

        expect(card.classList.contains('blog-card--no-cover')).toBe(false);
        expect(coverLink.style.display).not.toBe('none');
        expect(img.classList.contains('is-loaded')).toBe(true);
        expect(img.classList.contains('opacity-100')).toBe(true);
    });

    it('does not trigger error state for deferred images', () => {
        initAvatarFallbacks(document);

        const card = document.querySelector('#card-3');
        const coverLink = card.querySelector('.blog-card__cover-link');
        const img = card.querySelector('img[data-cover-img]');

        img.dispatchEvent(new Event('error'));

        expect(card.classList.contains('blog-card--no-cover')).toBe(false);
        expect(coverLink.style.display).not.toBe('none');
        expect(img.classList.contains('is-error')).toBe(false);
    });

    it('renders load button for deferred image and prevents link navigation on click', () => {
        const card = document.querySelector('#card-3');
        const coverLink = card.querySelector('.blog-card__cover-link');
        coverLink.dataset.loadText = 'Görseli Yükle';
        coverLink.dataset.loadingText = 'Yükleniyor...';

        let linkClicked = false;
        coverLink.addEventListener('click', () => {
            linkClicked = true;
        });

        initAvatarFallbacks(document);

        const loadBtn = coverLink.querySelector('.blog-cover-placeholder__load-btn');
        expect(loadBtn).not.toBeNull();
        expect(loadBtn.textContent).toContain('Görseli Yükle');

        loadBtn.click();
        expect(linkClicked).toBe(false);

        const img = card.querySelector('img[data-cover-img]');
        expect(img.src).toBe('https://example.com/deferred-cover.jpg');

        img.dispatchEvent(new Event('load'));
        const placeholder = coverLink.querySelector('.blog-cover-placeholder');
        expect(placeholder.style.display).toBe('none');
        expect(img.classList.contains('is-loaded')).toBe(true);
    });

    it('provides retry button on image error and prevents duplicate placeholders', () => {
        const card = document.querySelector('#card-1');
        const coverLink = card.querySelector('.blog-card__cover-link');
        coverLink.dataset.retryText = 'Yeniden Dene';
        coverLink.dataset.loadingText = 'Yükleniyor...';

        initAvatarFallbacks(document);

        const img = card.querySelector('img[data-cover-img]');
        img.dispatchEvent(new Event('error'));

        let placeholders = coverLink.querySelectorAll('.blog-cover-placeholder');
        expect(placeholders.length).toBe(1);

        const retryBtn = coverLink.querySelector('.blog-cover-placeholder__load-btn');
        expect(retryBtn).not.toBeNull();
        expect(retryBtn.textContent).toContain('Yeniden Dene');

        img.dispatchEvent(new Event('error'));
        placeholders = coverLink.querySelectorAll('.blog-cover-placeholder');
        expect(placeholders.length).toBe(1);
    });

    it('triggers retry when clicking the cover container on error and prevents link navigation', () => {
        const card = document.querySelector('#card-1');
        const coverLink = card.querySelector('.blog-card__cover-link');
        coverLink.dataset.retryText = 'Yeniden Dene';
        coverLink.dataset.loadingText = 'Yükleniyor...';

        let linkClicked = false;
        coverLink.addEventListener('click', () => {
            linkClicked = true;
        });

        initAvatarFallbacks(document);

        const img = card.querySelector('img[data-cover-img]');
        img.dispatchEvent(new Event('error'));

        expect(coverLink.classList.contains('is-retryable')).toBe(true);
        const placeholder = coverLink.querySelector('.blog-cover-placeholder');
        expect(placeholder.classList.contains('has-load-btn')).toBe(true);

        const retryBtn = coverLink.querySelector('.blog-cover-placeholder__load-btn');
        expect(retryBtn.textContent).toContain('Yeniden Dene');

        placeholder.click();

        expect(linkClicked).toBe(false);
        expect(retryBtn.disabled).toBe(true);
        expect(retryBtn.textContent).toContain('Yükleniyor...');
        expect(img.classList.contains('hidden')).toBe(false);

        img.dispatchEvent(new Event('load'));
        expect(coverLink.classList.contains('is-retryable')).toBe(false);
        expect(placeholder.style.display).toBe('none');
        expect(img.classList.contains('is-loaded')).toBe(true);
    });
});
