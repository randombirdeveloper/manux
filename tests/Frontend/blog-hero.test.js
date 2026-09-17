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
          <button type="button" class="blog-hero-btn--prev" aria-label="Previous"></button>
          <button type="button" class="blog-hero-btn--next" aria-label="Next"></button>
          <div class="blog-hero-pagination"></div>
          <button type="button" class="blog-hero-autoplay-toggle" data-hero-autoplay-toggle="true" data-label-play="Play" data-label-pause="Pause" aria-label="Pause">
            <i class="fa-solid fa-pause"></i>
          </button>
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

    const swapEvent = new CustomEvent('htmx:afterSwap', { detail: { target: document.body } });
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
});
