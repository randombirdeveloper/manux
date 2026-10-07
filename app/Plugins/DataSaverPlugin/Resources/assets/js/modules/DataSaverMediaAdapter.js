const MAX_CONCURRENT_DOWNLOADS = 3;
let ioObserver = null;

export function getIntersectionObserver(onIntersect) {
    if (!ioObserver && typeof IntersectionObserver !== 'undefined') {
        ioObserver = new IntersectionObserver((entries, obs) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const target = entry.target;
                    obs.unobserve(target);
                    if (typeof onIntersect === 'function') {
                        onIntersect(target);
                    } else {
                        activateSingleMedia(target);
                    }
                }
            });
        }, { rootMargin: '200px 0px' });
    }
    return ioObserver;
}

export function activateSingleMedia(el) {
    if (!el) return;
    if (el.tagName === 'IMG') {
        const src = el.dataset.originalSrc || el.dataset.src;
        if (src) {
            el.src = src;
            if (el.dataset.srcset) el.srcset = el.dataset.srcset;
            el.classList.remove('hidden');
            delete el.dataset.src;
            delete el.dataset.srcset;
            if (typeof window !== 'undefined' && typeof window.initAvatarFallbacks === 'function' && (el.hasAttribute('data-avatar-img') || el.classList.contains('user-avatar-img') || el.dataset.mediaType === 'avatar')) {
                window.initAvatarFallbacks(el.closest('.user-avatar-wrap, .profile-avatar-wrap, [data-user-avatar]') || el.parentElement || document);
            }
        }
    } else if (el.tagName === 'VIDEO' || el.tagName === 'AUDIO') {
        if (el.dataset.poster) el.poster = el.dataset.poster;
        if (el.dataset.src) el.src = el.dataset.src;
        el.querySelectorAll('source[data-src]').forEach(s => {
            s.src = s.dataset.src;
            delete s.dataset.src;
        });
        el.load();
    } else if (el.tagName === 'IFRAME') {
        if (el.dataset.src) el.src = el.dataset.src;
    } else if (el.dataset.bgImage) {
        el.style.backgroundImage = `url("${el.dataset.bgImage}")`;
    }
    el.removeAttribute('data-data-saver-adapted');
}

export function restoreMediaElements(scope, updateCounterFn) {
    const root = (scope && typeof scope.querySelectorAll === 'function') ? scope : document;
    const adaptedImages = root.querySelectorAll('img[data-data-saver-adapted], img[data-src], video[data-src], iframe[data-src], [data-bg-image], .data-saver-media, img[data-saver-deferred], [data-saver-avatar-deferred] img');
    adaptedImages.forEach(el => {
        const card = el.previousElementSibling?.classList?.contains('data-saver-image-card')
            ? el.previousElementSibling
            : null;
        if (card) {
            card.remove();
        }
        const wrap = el.closest?.('[data-saver-avatar-deferred]');
        if (wrap) {
            wrap.removeAttribute('data-saver-avatar-deferred');
            wrap.removeAttribute('role');
            wrap.removeAttribute('tabindex');
            wrap.removeAttribute('aria-label');
        }
        activateSingleMedia(el);
        if (el.dataset.originalSrc) {
            el.setAttribute('src', el.dataset.originalSrc);
            delete el.dataset.originalSrc;
        }
        el.removeAttribute('data-data-saver-adapted');
        el.removeAttribute('data-saver-deferred');
        el.removeAttribute('data-saver-region-id');
        el.removeAttribute('data-manually-loaded');
        delete el.dataset.manuallyLoaded;
        delete el.dataset.dataSaverAdapted;
        delete el.dataset.saverDeferred;
        el.classList.remove('hidden', 'opacity-0');
    });
    const deferredWraps = root.querySelectorAll('[data-saver-avatar-deferred]');
    deferredWraps.forEach(wrap => {
        wrap.removeAttribute('data-saver-avatar-deferred');
        wrap.removeAttribute('role');
        wrap.removeAttribute('tabindex');
        wrap.removeAttribute('aria-label');
    });
    if (root === document) {
        document.querySelectorAll('[data-saver-region-bar]').forEach(bar => bar.remove());
        document.querySelectorAll('[data-saver-region-id]').forEach(region => region.removeAttribute('data-saver-region-id'));
        document.querySelectorAll('img[data-saver-region-id]').forEach(img => img.removeAttribute('data-saver-region-id'));
        if (typeof updateCounterFn === 'function') {
            updateCounterFn(0);
        }
    }
    if (typeof window !== 'undefined' && typeof window.initAvatarFallbacks === 'function') {
        window.initAvatarFallbacks(root);
    }
}

export function applyEcoMode(scope, updateCounterFn) {
    const root = (scope && typeof scope.querySelectorAll === 'function') ? scope : document;
    const videos = root.querySelectorAll('video');
    videos.forEach(v => {
        v.autoplay = false;
        v.preload = 'none';
    });

    const observer = getIntersectionObserver();
    const lazyElements = root.querySelectorAll('img[data-src], [data-bg-image]');
    lazyElements.forEach(el => {
        if (observer) {
            observer.observe(el);
        } else {
            activateSingleMedia(el);
        }
    });
    if (root === document && typeof updateCounterFn === 'function') {
        updateCounterFn(0);
    }
}

export function getBlockedCount() {
    if (typeof document === 'undefined') return 0;
    return document.querySelectorAll('.data-saver-image-card, [data-saver-avatar-deferred]').length;
}

export function setBlockedCount(count) {
    updateBlockedCounter(count);
}

export function updateBlockedCounter(count) {
    if (typeof document === 'undefined') return;
    const counters = document.querySelectorAll('[data-saver-blocked-counter]');
    counters.forEach(counter => {
        if (count > 0) {
            const tpl = counter.dataset.template || ':count';
            counter.textContent = tpl.replace(':count', String(count));
            counter.classList.remove('hidden');
        } else {
            counter.classList.add('hidden');
        }
    });
}

export function updateBlockedMediaCounter(count) {
    updateBlockedCounter(count);
}

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

export function loadImage(img, card, avatarWrap, callbacks = {}) {
    if (!img) return;
    const regionId = img.dataset.saverRegionId || '';
    const wrap = avatarWrap || img.closest('.user-avatar-wrap, .profile-avatar-wrap, .profile-thread-item__avatar, .profile-user-card__avatar, .blog-card__author, .blog-article__author, .blog-comment__avatar-wrap, .blog-hero-slide__author, [data-user-avatar]');
    const src = img.dataset.originalSrc || img.dataset.src;
    if (src) {
        img.src = src;
        if (img.dataset.srcset) img.srcset = img.dataset.srcset;
        delete img.dataset.src;
    }
    img.classList.remove('hidden', 'opacity-0');
    img.classList.add('opacity-100', 'is-loaded');
    img.dataset.manuallyLoaded = '1';
    img.removeAttribute('data-data-saver-adapted');
    img.removeAttribute('data-saver-deferred');
    delete img.dataset.saverDeferred;
    delete img.dataset.dataSaverAdapted;
    img.removeAttribute('data-saver-region-id');
    if (card && card.parentNode) {
        card.parentNode.removeChild(card);
    }
    if (wrap) {
        wrap.removeAttribute('data-saver-avatar-deferred');
        wrap.removeAttribute('role');
        wrap.removeAttribute('tabindex');
        wrap.removeAttribute('aria-label');
        const fallback = wrap.querySelector('[data-avatar-fallback], .avatar-fallback, .user-avatar-fallback, .blog-card__author-avatar--initial, .blog-hero-slide__author-avatar--initial, .blog-article__author-avatar--initial, .blog-comment__avatar--initial');
        if (fallback) {
            fallback.classList.add('hidden');
            fallback.setAttribute('aria-hidden', 'true');
        }
    }
    const remaining = getBlockedCount();
    updateBlockedCounter(remaining);
    if (typeof callbacks.ensureRegionLoadButtons === 'function') {
        callbacks.ensureRegionLoadButtons(regionId);
    }
    if (typeof window !== 'undefined' && typeof window.initAvatarFallbacks === 'function') {
        window.initAvatarFallbacks(wrap || img.parentElement || document);
    }
}

export function loadImagesConcurrently(adaptedImages, onComplete = null, callbacks = {}) {
    if (adaptedImages.length === 0) {
        if (typeof onComplete === 'function') onComplete();
        return;
    }

    let activeCount = 0;
    let index = 0;
    let completed = false;

    function next() {
        while (activeCount < MAX_CONCURRENT_DOWNLOADS && index < adaptedImages.length) {
            const img = adaptedImages[index++];
            const card = img.previousElementSibling?.classList.contains('data-saver-image-card')
                ? img.previousElementSibling
                : null;
            const wrap = img.closest('.user-avatar-wrap, .profile-avatar-wrap, .profile-thread-item__avatar, .profile-user-card__avatar, [data-user-avatar]');

            activeCount++;
            const temp = new Image();
            temp.onload = () => {
                loadImage(img, card, wrap, callbacks);
                activeCount--;
                next();
            };
            temp.onerror = () => {
                activeCount--;
                if (card) {
                    const btn = card.querySelector('.btn-load-single-image');
                    if (btn) btn.textContent = '...';
                }
                next();
            };
            temp.src = img.dataset.originalSrc || img.dataset.src;
        }
        if (!completed && activeCount === 0 && index >= adaptedImages.length) {
            completed = true;
            if (typeof onComplete === 'function') onComplete();
        }
    }

    next();
}

export function adaptMediaElements(scope, force = false, options = {}) {
    const root = (scope && typeof scope.querySelectorAll === 'function') ? scope : document;
    const isHigh = options.effectiveLevel === 'high';
    const i18n = (typeof window !== 'undefined' && window.DataSaverI18n) || {};
    const defaultLoadText = i18n.image_load_tooltip || '';
    const defaultMediaLabel = i18n.media_label || '';

    const targets = root.querySelectorAll('.post-content img, .postbit-content img, [data-post-content] img, .user-content-typography img, .blog-article__content img, img.blog-card__cover, img.blog-article__cover, img[data-cover-img], .blog-card__cover-link img, .blog-article__cover-wrap img, img[data-src], img.hero-card__avatar, .hero-card img, img.user-avatar-img, img[data-avatar-img], [data-user-avatar] img, .blog-card__author-avatar, .blog-hero-slide__author-avatar, .blog-article__author-avatar, .blog-comment__avatar, .blog-card__author img, .blog-article__author img, .blog-comment__avatar-wrap img, [data-media-type="avatar"], .data-saver-media, .lang-btn__flag, .language-selection-btn__flag');
    targets.forEach(img => {
        if (img.closest('.site-header, .navbar, .brand') || img.hasAttribute('data-no-data-saver')) return;
        const isAvatar = img.classList.contains('avatar')
            || img.hasAttribute('data-avatar-img')
            || img.classList.contains('user-avatar-img')
            || img.classList.contains('blog-card__author-avatar')
            || img.classList.contains('blog-hero-slide__author-avatar')
            || img.classList.contains('blog-article__author-avatar')
            || img.classList.contains('blog-comment__avatar')
            || img.dataset.mediaType === 'avatar'
            || (typeof img.className === 'string' && img.className.includes('avatar'))
            || Boolean(img.closest('.discussion-row__avatar-col, .thread-card__avatar, .thread-row__avatar, .feed-card__avatar-link, .postbit__avatar-wrap, .hero-card__avatar-wrap, .hero-card__lead, .profile-thread-item__avatar, .profile-user-card__avatar, .user-avatar-wrap, .blog-card__author, .blog-article__author, .blog-comment__avatar-wrap, .blog-hero-slide__author, [data-user-avatar], [class*="avatar"]'));

        if (isAvatar && !isHigh) {
            const observer = getIntersectionObserver();
            if (observer) observer.observe(img);
            else activateSingleMedia(img);
            return;
        }

        if (img.dataset.dataSaverAdapted === '1') {
            return;
        }

        if (!force && img.dataset.manuallyLoaded === '1') {
            return;
        }

        const originalSrc = img.getAttribute('src') || img.dataset.src;
        if (!originalSrc || originalSrc.startsWith('data:')) return;

        const altText = img.getAttribute('alt') || '';
        const tooltipText = img.getAttribute('data-load-text') || (isAvatar ? defaultLoadText : (altText ? `${altText} — ${defaultLoadText}` : defaultLoadText));

        const avatarWrap = img.closest('.user-avatar-wrap, .profile-avatar-wrap, .profile-thread-item__avatar, .profile-user-card__avatar, .blog-card__author, .blog-article__author, .blog-comment__avatar-wrap, .blog-hero-slide__author, [data-user-avatar]') || img.parentElement;
        const avatarFallback = avatarWrap ? avatarWrap.querySelector('[data-avatar-fallback], .avatar-fallback, .user-avatar-fallback, .blog-card__author-avatar--initial, .blog-hero-slide__author-avatar--initial, .blog-article__author-avatar--initial, .blog-comment__avatar--initial') : null;

        img.dataset.dataSaverAdapted = '1';
        img.dataset.originalSrc = originalSrc;
        if (typeof options.resolveMediaRegion === 'function' && typeof options.getMediaRegionId === 'function') {
            img.dataset.saverRegionId = options.getMediaRegionId(options.resolveMediaRegion(img));
        }
        img.removeAttribute('src');
        img.classList.remove('opacity-100', 'is-loaded');
        img.classList.add('opacity-0', 'hidden');

        if (isAvatar && avatarWrap && avatarFallback) {
            img.setAttribute('data-saver-deferred', '1');
            img.dataset.saverDeferred = '1';
            avatarWrap.setAttribute('data-saver-avatar-deferred', '1');
            avatarWrap.setAttribute('role', 'button');
            avatarWrap.setAttribute('tabindex', '0');
            if (tooltipText) {
                avatarWrap.setAttribute('aria-label', tooltipText);
            }
            avatarFallback.classList.remove('hidden');
            avatarFallback.removeAttribute('aria-hidden');

            if (!avatarWrap.__saverAvatarBound) {
                avatarWrap.__saverAvatarBound = true;
                const onAvatarActivate = (e) => {
                    if (avatarWrap.hasAttribute('data-saver-avatar-deferred')) {
                        if (e) {
                            e.preventDefault();
                            e.stopPropagation();
                        }
                        loadImage(img, null, avatarWrap, options.callbacks);
                    }
                };
                avatarWrap.addEventListener('click', onAvatarActivate);
                avatarWrap.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        onAvatarActivate(e);
                    }
                });
            }
        } else {
            const card = document.createElement('div');
            card.className = isAvatar
                ? 'data-saver-image-card data-saver-image-card--avatar'
                : 'data-saver-image-card data-saver-image-card--media';

            card.setAttribute('role', 'button');
            card.setAttribute('tabindex', '0');
            if (tooltipText) {
                card.setAttribute('aria-label', tooltipText);
            }

            const tooltipContent = tooltipText || defaultLoadText;

            if (isAvatar) {
                card.innerHTML = `
                    <i class="fa-solid fa-user" aria-hidden="true"></i>
                    <span class="data-saver-tooltip" role="tooltip">${escapeHtml(tooltipContent)}</span>
                    <span class="sr-only">${escapeHtml(altText || 'Avatar')}</span>
                    <button type="button" class="sr-only btn-load-single-image" tabindex="-1" aria-hidden="true"></button>
                `;
            } else {
                card.innerHTML = `
                    <i class="fa-solid fa-image text-xs text-primary/80" aria-hidden="true"></i>
                    <span class="text-xs text-muted font-medium truncate max-w-[200px]">${altText ? escapeHtml(altText) : defaultMediaLabel}</span>
                    <span class="data-saver-tooltip" role="tooltip">${escapeHtml(tooltipContent)}</span>
                    <span class="sr-only">${escapeHtml(altText)}</span>
                    <button type="button" class="sr-only btn-load-single-image" tabindex="-1" aria-hidden="true"></button>
                `;
            }

            img.parentNode.insertBefore(card, img);

            const handleLoad = (e) => {
                if (e) {
                    e.preventDefault();
                    e.stopPropagation();
                }
                loadImage(img, card, avatarWrap, options.callbacks);
            };

            card.addEventListener('click', handleLoad);
            card.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    handleLoad(e);
                }
            });

            const loadBtn = card.querySelector('.btn-load-single-image');
            if (loadBtn) {
                loadBtn.addEventListener('click', handleLoad);
            }
        }
    });

    updateBlockedCounter(getBlockedCount());
    if (typeof options.callbacks?.ensureRegionLoadButtons === 'function') {
        options.callbacks.ensureRegionLoadButtons();
    }
}
