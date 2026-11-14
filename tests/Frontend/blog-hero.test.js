import { describe, it, expect, beforeEach, vi } from 'vitest';
import { initBlogHero } from '../../themes/default/assets/js/blog-hero.js';

describe('Blog Hero Component', () => {
  beforeEach(() => {
    document.body.innerHTML = `
      <div class="blog-hero-slider-wrap" data-blog-hero="true" data-autoplay="true">
        <div class="swiper blog-hero-swiper">
          <div class="swiper-wrapper">
            <div class="swiper-slide blog-hero-slide">
              <span class="blog-ai-badge">AI</span>
              <h2>Post 1</h2>
            </div>
            <div class="swiper-slide blog-hero-slide">
              <h2>Post 2</h2>
            </div>
          </div>
          <div class="blog-hero-controls">
            <button type="button" class="blog-hero-btn blog-hero-btn--prev" data-slider-prev="true" aria-label="Previous">
              <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
            </button>
            <div class="blog-hero-pagination"></div>
            <button type="button" class="blog-hero-btn blog-hero-btn--next" data-slider-next="true" aria-label="Next">
              <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            </button>
            <button type="button" class="blog-hero-btn blog-hero-btn--autoplay" data-hero-autoplay-toggle="true" data-label-play="Play" data-label-pause="Pause" aria-label="Pause">
              <i class="fa-solid fa-pause"></i>
            </button>
          </div>
        </div>
      </div>
    `;
  });

  it('initializes swiper instance and attaches instance to container element', () => {
    initBlogHero(document);

    const container = document.querySelector('[data-blog-hero="true"]');
    expect(container.getAttribute('data-bound')).toBe('1');
    expect(container.__swiperInstance).toBeDefined();
    expect(typeof container.__swiperInstance.destroy).toBe('function');
  });

  it('ensures navigation buttons contain only one fontawesome icon and no injected svgs', () => {
    initBlogHero(document);

    const prevBtn = document.querySelector('.blog-hero-btn--prev');
    const nextBtn = document.querySelector('.blog-hero-btn--next');

    expect(prevBtn.querySelectorAll('svg').length).toBe(0);
    expect(nextBtn.querySelectorAll('svg').length).toBe(0);
    expect(prevBtn.querySelectorAll('i').length).toBe(1);
    expect(nextBtn.querySelectorAll('i').length).toBe(1);
    expect(prevBtn.querySelector('i').classList.contains('fa-chevron-left')).toBe(true);
    expect(nextBtn.querySelector('i').classList.contains('fa-chevron-right')).toBe(true);
  });

  it('destroys existing instance when re-initialized to prevent duplicates', () => {
    initBlogHero(document);
    const container = document.querySelector('[data-blog-hero="true"]');
    const firstInstance = container.__swiperInstance;
    const destroySpy = vi.spyOn(firstInstance, 'destroy');

    initBlogHero(document);

    expect(destroySpy).toHaveBeenCalled();
    expect(container.__swiperInstance).toBeDefined();
    expect(container.__swiperInstance).not.toBe(firstInstance);
  });

  it('does not initialize when container has no slides', () => {
    document.body.innerHTML = `
      <div class="blog-hero-slider-wrap" data-blog-hero="true">
        <div class="swiper blog-hero-swiper">
          <div class="swiper-wrapper"></div>
        </div>
      </div>
    `;

    initBlogHero(document);
    const container = document.querySelector('[data-blog-hero="true"]');
    expect(container.__swiperInstance).toBeUndefined();
    expect(container.getAttribute('data-bound')).toBeNull();
  });

  it('toggles autoplay on autoplay button click', () => {
    initBlogHero(document);

    const container = document.querySelector('[data-blog-hero="true"]');
    const swiper = container.__swiperInstance;
    const toggleBtn = container.querySelector('[data-hero-autoplay-toggle="true"]');
    const icon = toggleBtn.querySelector('i');

    expect(toggleBtn.getAttribute('aria-label')).toBe('Pause');
    expect(icon.className).toContain('fa-pause');

    toggleBtn.click();

    expect(toggleBtn.getAttribute('aria-label')).toBe('Play');
    expect(icon.className).toContain('fa-play');

    toggleBtn.click();

    expect(toggleBtn.getAttribute('aria-label')).toBe('Pause');
    expect(icon.className).toContain('fa-pause');
  });

  it('re-initializes on htmx afterSwap event', () => {
    initBlogHero(document);

    const container = document.querySelector('[data-blog-hero="true"]');
    const firstInstance = container.__swiperInstance;
    const destroySpy = vi.spyOn(firstInstance, 'destroy');

    const swapEvent = new CustomEvent('htmx:after:swap', { detail: { target: document.body } });
    document.dispatchEvent(swapEvent);

    expect(destroySpy).toHaveBeenCalled();
    expect(container.__swiperInstance).toBeDefined();
  });

  it('re-initializes on pagebuilder rendered event', () => {
    initBlogHero(document);

    const container = document.querySelector('[data-blog-hero="true"]');
    const firstInstance = container.__swiperInstance;
    const destroySpy = vi.spyOn(firstInstance, 'destroy');

    const pbEvent = new CustomEvent('pagebuilder:rendered', { detail: { target: document.body } });
    document.dispatchEvent(pbEvent);

    expect(destroySpy).toHaveBeenCalled();
    expect(container.__swiperInstance).toBeDefined();
  });

  it('unmounts cleanly and removes data-bound attribute', () => {
    initBlogHero(document);
    const container = document.querySelector('[data-blog-hero="true"]');
    expect(container.getAttribute('data-bound')).toBe('1');
    const instance = container.__swiperInstance;
    const destroySpy = vi.spyOn(instance, 'destroy');

    window.unmountBlogHero(document);

    expect(destroySpy).toHaveBeenCalled();
    expect(container.__swiperInstance).toBeUndefined();
    expect(container.getAttribute('data-bound')).toBeNull();
  });

  it('supports poster slides with cover backdrop and contain image', () => {
    document.body.innerHTML = `
      <div class="blog-hero-slider-wrap" data-blog-hero="true">
        <div class="swiper blog-hero-swiper">
          <div class="swiper-wrapper">
            <div class="swiper-slide blog-hero-slide" data-cover-type="poster">
              <div class="blog-hero-slide__inner">
                <div class="blog-hero-slide__cover-wrap blog-hero-slide__cover-wrap--poster" data-cover-type="poster">
                  <div class="blog-hero-slide__cover-backdrop" style="background-image: url('/uploads/anime.webp');"></div>
                  <img src="/uploads/anime.webp" alt="Anime Poster" class="blog-hero-slide__cover blog-hero-slide__cover--poster" width="600" height="360" />
                </div>
                <div class="blog-hero-slide__content">
                  <h2>Anime Title</h2>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    `;

    initBlogHero(document);
    const container = document.querySelector('[data-blog-hero="true"]');
    expect(container.getAttribute('data-bound')).toBe('1');

    const backdrop = container.querySelector('.blog-hero-slide__cover-backdrop');
    const posterImg = container.querySelector('.blog-hero-slide__cover--poster');

    expect(backdrop).not.toBeNull();
    expect(posterImg).not.toBeNull();
    expect(posterImg.getAttribute('width')).toBe('600');
    expect(posterImg.getAttribute('height')).toBe('360');
  });
});
