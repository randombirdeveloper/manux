import Swiper from 'swiper';
import { Navigation, Pagination, Autoplay, A11y } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';
import 'swiper/css/autoplay';
import 'swiper/css/a11y';

export function initBlogHero(scope = document) {
    const containers = scope.querySelectorAll('[data-blog-hero="true"], [data-blog-slider="true"]');

    containers.forEach((container) => {
        if (container.__swiperInstance) {
            try {
                container.__swiperInstance.destroy(true, true);
            } catch (e) {}
            delete container.__swiperInstance;
        }

        const swiperEl = container.querySelector('.blog-hero-swiper') || container.querySelector('.swiper') || container;
        const slides = swiperEl.querySelectorAll('.swiper-slide, .blog-hero-slide, .blog-slider__slide');
        if (slides.length === 0) {
            return;
        }

        const autoplayEnabled = container.getAttribute('data-autoplay') === 'true';
        const prefersReducedMotion = typeof window !== 'undefined' && window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        const prevEl = container.querySelector('.blog-hero-btn--prev') || container.querySelector('.swiper-button-prev') || container.querySelector('[data-slider-prev="true"]');
        const nextEl = container.querySelector('.blog-hero-btn--next') || container.querySelector('.swiper-button-next') || container.querySelector('[data-slider-next="true"]');
        const paginationEl = container.querySelector('.blog-hero-pagination') || container.querySelector('.swiper-pagination') || container.querySelector('.blog-slider__dots');
        const autoplayToggleBtn = container.querySelector('[data-hero-autoplay-toggle="true"]');

        const options = {
            modules: [Navigation, Pagination, Autoplay, A11y],
            slidesPerView: 1,
            spaceBetween: 0,
            loop: slides.length > 1,
            speed: prefersReducedMotion ? 0 : 500,
            navigation: {
                prevEl: prevEl,
                nextEl: nextEl,
            },
            pagination: {
                el: paginationEl,
                clickable: true,
            },
            a11y: {
                enabled: true,
            },
        };

        if (autoplayEnabled && !prefersReducedMotion && slides.length > 1) {
            options.autoplay = {
                delay: 5000,
                disableOnInteraction: false,
                pauseOnMouseEnter: true,
            };
        }

        let swiper = null;
        try {
            swiper = new Swiper(swiperEl, options);
            container.__swiperInstance = swiper;
            container.setAttribute('data-bound', '1');
        } catch (err) {
            return;
        }

        if (autoplayToggleBtn && swiper && autoplayEnabled && !prefersReducedMotion) {
            let isPlaying = true;
            autoplayToggleBtn.addEventListener('click', () => {
                if (!swiper.autoplay) {
                    return;
                }
                if (isPlaying) {
                    swiper.autoplay.stop();
                    isPlaying = false;
                    autoplayToggleBtn.setAttribute('aria-label', autoplayToggleBtn.getAttribute('data-label-play') || '');
                    const icon = autoplayToggleBtn.querySelector('i');
                    if (icon) {
                        icon.className = 'fa-solid fa-play';
                    }
                } else {
                    swiper.autoplay.start();
                    isPlaying = true;
                    autoplayToggleBtn.setAttribute('aria-label', autoplayToggleBtn.getAttribute('data-label-pause') || '');
                    const icon = autoplayToggleBtn.querySelector('i');
                    if (icon) {
                        icon.className = 'fa-solid fa-pause';
                    }
                }
            });
        }
    });
}

if (typeof window !== 'undefined' && !window.__blogHeroEventsAttached) {
    window.__blogHeroEventsAttached = true;
    document.addEventListener('htmx:afterSwap', (e) => {
        initBlogHero(e.detail?.target || document);
    });
    document.addEventListener('htmx:historyRestore', () => {
        initBlogHero(document);
    });
    document.addEventListener('pagebuilder:rendered', (e) => {
        initBlogHero(e.detail?.target || document);
    });
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initBlogHero());
    } else {
        initBlogHero();
    }
}
