import { initBlogHero, unmountBlogHero } from './blog-hero.js';

export function initBlogSlider(scope = document) {
    initBlogHero(scope);
    const root = scope instanceof Element || scope instanceof Document ? scope : document;
    const containers = root.querySelectorAll('[data-blog-slider="true"]:not([data-bound="1"])');

    containers.forEach((container) => {
        container.setAttribute('data-bound', '1');

        const slides = Array.from(container.querySelectorAll('.blog-slider__slide'));
        const dots = Array.from(container.querySelectorAll('.blog-slider__dot'));
        const prevBtn = container.querySelector('[data-slider-prev="true"]');
        const nextBtn = container.querySelector('[data-slider-next="true"]');
        const isAutoplay = container.getAttribute('data-autoplay') === 'true';

        if (slides.length <= 1) {
            return;
        }

        let currentIndex = 0;
        let autoplayTimer = null;
        let touchStartX = 0;
        let touchEndX = 0;

        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function goToSlide(index) {
            if (index < 0) {
                index = slides.length - 1;
            } else if (index >= slides.length) {
                index = 0;
            }

            slides.forEach((slide, idx) => {
                const isActive = idx === index;
                slide.classList.toggle('is-active', isActive);
                slide.setAttribute('aria-hidden', isActive ? 'false' : 'true');
            });

            dots.forEach((dot, idx) => {
                dot.classList.toggle('is-active', idx === index);
            });

            currentIndex = index;
        }

        function startAutoplay() {
            if (!isAutoplay || prefersReducedMotion) {
                return;
            }
            stopAutoplay();
            autoplayTimer = setInterval(() => {
                goToSlide(currentIndex + 1);
            }, 5000);
        }

        function stopAutoplay() {
            if (autoplayTimer !== null) {
                clearInterval(autoplayTimer);
                autoplayTimer = null;
            }
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                goToSlide(currentIndex - 1);
                stopAutoplay();
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                goToSlide(currentIndex + 1);
                stopAutoplay();
            });
        }

        dots.forEach((dot, idx) => {
            dot.addEventListener('click', () => {
                goToSlide(idx);
                stopAutoplay();
            });
        });

        container.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft') {
                goToSlide(currentIndex - 1);
                stopAutoplay();
            } else if (e.key === 'ArrowRight') {
                goToSlide(currentIndex + 1);
                stopAutoplay();
            }
        });

        container.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0].screenX;
        }, { passive: true });

        container.addEventListener('touchend', (e) => {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        }, { passive: true });

        function handleSwipe() {
            const diff = touchEndX - touchStartX;
            if (Math.abs(diff) > 40) {
                if (diff < 0) {
                    goToSlide(currentIndex + 1);
                } else {
                    goToSlide(currentIndex - 1);
                }
                stopAutoplay();
            }
        }

        container.addEventListener('mouseenter', stopAutoplay);
        container.addEventListener('mouseleave', startAutoplay);
        container.addEventListener('focusin', stopAutoplay);
        container.addEventListener('focusout', startAutoplay);

        startAutoplay();
    });
}

export { unmountBlogHero };

if (typeof window !== 'undefined') {
    window.initBlogSlider = initBlogSlider;
    window.unmountBlogHero = unmountBlogHero;
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initBlogSlider(document));
    } else {
        initBlogSlider(document);
    }
    document.addEventListener('app:pageReady', (e) => initBlogSlider(e.detail?.rootElement || document));
    document.addEventListener('htmx:after:swap', (e) => initBlogSlider((e.detail?.ctx?.target ?? e.target) || document));
    document.addEventListener('htmx:after:settle', (e) => initBlogSlider((e.detail?.ctx?.target ?? e.target) || document));
    document.addEventListener('app:historyRestored', () => initBlogSlider(document));
}
