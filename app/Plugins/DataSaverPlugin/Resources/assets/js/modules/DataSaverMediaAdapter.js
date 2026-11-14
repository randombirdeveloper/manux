import {
    queryIncludingRoot,
    isExemptMedia,
    isInlineSource,
    captureResponsiveImage,
    restoreResponsiveImage,
    captureBackgroundImages,
    captureAuxiliaryImages
} from './DataSaverMediaSources.js';
import {
    isAvatarImage,
    findAvatarWrap,
    findAvatarFallback,
    isCategoryIconImage,
    findCategoryWrap,
    findCategoryFallback,
    prepareLazyMedia,
    renderMediaPlaceholder
} from './DataSaverMediaPlaceholder.js';

import {
    getBlockedCount,
    updateBlockedCounter
} from './DataSaverMediaMetrics.js';

import { loadMediaConcurrently } from './DataSaverDownloadQueue.js';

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
    el.dataset.manuallyLoaded = '1';

    const wrap = el.closest?.('[data-saver-avatar-deferred], [data-saver-category-deferred]');
    if (wrap) {
        wrap.removeAttribute('data-saver-avatar-deferred');
        wrap.removeAttribute('data-saver-category-deferred');
        wrap.removeAttribute('role');
        wrap.removeAttribute('tabindex');
        wrap.removeAttribute('aria-label');
        const avatarFallback = findAvatarFallback(wrap);
        if (avatarFallback) {
            avatarFallback.classList.add('hidden');
            avatarFallback.setAttribute('aria-hidden', 'true');
        }
        const categoryFallback = findCategoryFallback(wrap);
        if (categoryFallback) {
            categoryFallback.classList.add('hidden');
            categoryFallback.setAttribute('aria-hidden', 'true');
        }
    }

    el.removeAttribute('data-data-saver-adapted');
    el.removeAttribute('data-saver-deferred');
    el.removeAttribute('data-saver-region-id');
    delete el.dataset.saverDeferred;
    delete el.dataset.saverNonvisualDeferred;
    delete el.dataset.dataSaverAdapted;

    if (el.tagName === 'IMG') {
        const src = el.dataset.originalSrc || el.dataset.src;
        restoreResponsiveImage(el);
        if (src) {
            el.src = src;
            delete el.dataset.src;
        }
        el.classList.remove('hidden', 'opacity-0');
        el.classList.add('opacity-100', 'is-loaded');
        if (typeof window !== 'undefined' && typeof window.initAvatarFallbacks === 'function' && (el.hasAttribute('data-avatar-img') || el.classList.contains('user-avatar-img') || el.dataset.mediaType === 'avatar')) {
            window.initAvatarFallbacks(wrap || el.closest('.user-avatar-wrap, .profile-avatar-wrap, [data-user-avatar]') || el.parentElement || document);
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
    } else if (el.localName === 'image' && el.dataset.saverHref) {
        el.setAttribute('href', el.dataset.saverHref);
        delete el.dataset.saverHref;
        el.classList.remove('hidden');
    } else if (el.tagName === 'INPUT' && el.dataset.src) {
        el.src = el.dataset.src;
        delete el.dataset.src;
        el.classList.remove('hidden');
    } else if (el.dataset.bgImageStyle) {
        el.style.backgroundImage = el.dataset.bgImageStyle;
        delete el.dataset.bgImageStyle;
    } else if (el.dataset.bgImage) {
        el.style.backgroundImage = `url("${el.dataset.bgImage}")`;
        delete el.dataset.bgImage;
    }
}

export function restoreMediaElements(scope, updateCounterFn) {
    const root = (scope && typeof scope.querySelectorAll === 'function') ? scope : document;
    const adaptedImages = queryIncludingRoot(root, 'img[data-data-saver-adapted], img[data-src], img[data-original-srcset], video[data-src], audio[data-src], iframe[data-src], [data-bg-image], [data-bg-image-style], [data-saver-href], [data-saver-input-image][data-src], .data-saver-media, img[data-saver-deferred], [data-saver-avatar-deferred] img, [data-saver-category-deferred] img');
    adaptedImages.forEach(el => {
        if (isExemptMedia(el)) return;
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
        const categoryWrap = el.closest?.('[data-saver-category-deferred]');
        if (categoryWrap) {
            categoryWrap.removeAttribute('data-saver-category-deferred');
            categoryWrap.removeAttribute('role');
            categoryWrap.removeAttribute('tabindex');
            categoryWrap.removeAttribute('aria-label');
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
        if (el.tagName === 'IMG') restoreResponsiveImage(el, true);
        el.classList.remove('hidden', 'opacity-0');
        el.classList.add('opacity-100', 'is-loaded');
    });
    const deferredWraps = root.querySelectorAll('[data-saver-avatar-deferred], [data-saver-category-deferred]');
    deferredWraps.forEach(wrap => {
        wrap.removeAttribute('data-saver-avatar-deferred');
        wrap.removeAttribute('data-saver-category-deferred');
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
    captureBackgroundImages(root);
    captureAuxiliaryImages(root);
    const videos = queryIncludingRoot(root, 'video');
    videos.forEach(v => {
        v.autoplay = false;
        v.preload = 'none';
    });

    const observer = getIntersectionObserver();
    const lazyElements = queryIncludingRoot(root, 'img[data-src], img[src], img[srcset], img[data-original-src], img[data-data-saver-adapted], picture img, [data-bg-image], [data-bg-image-style], [data-saver-href], [data-saver-input-image][data-src]');
    lazyElements.forEach(el => {
        if (isExemptMedia(el)) return;
        if (el.dataset.manuallyLoaded === '1') return;
        prepareLazyMedia(el);
        if (el.tagName === 'IMG') {
            const src = el.getAttribute('src') || el.dataset.src;
            if (!isInlineSource(src)) {
                if (!el.dataset.originalSrc) el.dataset.originalSrc = src;
                captureResponsiveImage(el);
                el.removeAttribute('src');
            }
        }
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

export function loadImage(img, card, avatarWrap, callbacks = {}) {
    if (!img) return;
    const regionId = img.dataset.saverRegionId || '';
    if (img.tagName !== 'IMG') {
        activateSingleMedia(img);
        updateBlockedCounter(getBlockedCount());
        if (typeof callbacks.ensureRegionLoadButtons === 'function') callbacks.ensureRegionLoadButtons(regionId);
        return;
    }
    const wrap = avatarWrap || findAvatarWrap(img);
    const categoryWrap = findCategoryWrap(img);
    const src = img.dataset.originalSrc || img.dataset.src;
    img.dataset.manuallyLoaded = '1';
    restoreResponsiveImage(img);
    if (src) {
        img.src = src;
        delete img.dataset.src;
    }
    img.classList.remove('hidden', 'opacity-0');
    img.classList.add('opacity-100', 'is-loaded');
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
        const fallback = findAvatarFallback(wrap);
        if (fallback) {
            fallback.classList.add('hidden');
            fallback.setAttribute('aria-hidden', 'true');
        }
    }
    if (categoryWrap) {
        categoryWrap.removeAttribute('data-saver-category-deferred');
        categoryWrap.removeAttribute('role');
        categoryWrap.removeAttribute('tabindex');
        categoryWrap.removeAttribute('aria-label');
        categoryWrap.classList.add('is-loaded');
        const fallback = findCategoryFallback(categoryWrap);
        if (fallback) {
            fallback.classList.add('hidden');
            fallback.setAttribute('aria-hidden', 'true');
        }
    }
    if (img.classList.contains('category-header__banner-image')) {
        img.closest('.category-header-card')?.classList.add('is-banner-loaded');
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
    loadMediaConcurrently(adaptedImages, onComplete, callbacks, loadImage);
}

export function adaptMediaElements(scope, force = false, options = {}) {
    const root = (scope && typeof scope.querySelectorAll === 'function') ? scope : document;
    const isHigh = options.effectiveLevel === 'high';
    let i18n = (typeof window !== 'undefined' && window.DataSaverI18n) || null;
    if (!i18n && typeof document !== 'undefined') {
        const el = document.getElementById('data-saver-i18n');
        if (el) {
            try {
                i18n = JSON.parse(el.textContent || '{}');
                if (typeof window !== 'undefined') {
                    window.DataSaverI18n = i18n;
                }
            } catch {}
        }
    }
    i18n = i18n || {};
    const dataSource = document.querySelector('[data-data-saver-container]');
    const defaultLoadText = i18n.image_load_tooltip || dataSource?.dataset.imageLoadTooltip || '';
    const defaultMediaLabel = i18n.media_label || dataSource?.dataset.mediaLabel || '';

    captureBackgroundImages(root, force);
    captureAuxiliaryImages(root, force);

    const targets = queryIncludingRoot(root, 'img');
    targets.forEach(img => {
        if (isExemptMedia(img)) return;
        const isAvatar = isAvatarImage(img);
        const isCategoryIcon = isCategoryIconImage(img);

        if (isAvatar && !isHigh) {
            prepareLazyMedia(img);
            const observer = getIntersectionObserver();
            if (observer) observer.observe(img);
            else activateSingleMedia(img);
            return;
        }

        if (img.dataset.dataSaverAdapted === '1' && !img.hasAttribute('src') && !img.hasAttribute('srcset')) {
            return;
        }

        if (!force && img.dataset.manuallyLoaded === '1') {
            return;
        }

        const originalSrc = img.getAttribute('src') || img.dataset.originalSrc || img.dataset.src || '';
        const originalSrcset = img.getAttribute('srcset') || img.dataset.originalSrcset || img.dataset.srcset || '';
        if (isInlineSource(originalSrc) && !originalSrcset) return;

        const altText = img.getAttribute('alt') || '';
        const tooltipText = img.getAttribute('data-load-text') || (isAvatar ? defaultLoadText : (altText ? `${altText} — ${defaultLoadText}` : defaultLoadText));

        const avatarWrap = isAvatar ? findAvatarWrap(img) : null;
        const avatarFallback = isAvatar ? findAvatarFallback(avatarWrap) : null;
        const categoryWrap = isCategoryIcon ? findCategoryWrap(img) : null;
        const categoryFallback = isCategoryIcon ? findCategoryFallback(categoryWrap) : null;

        img.dataset.dataSaverAdapted = '1';
        if (originalSrc) img.dataset.originalSrc = originalSrc;
        captureResponsiveImage(img);
        if (typeof options.resolveMediaRegion === 'function' && typeof options.getMediaRegionId === 'function') {
            img.dataset.saverRegionId = options.getMediaRegionId(options.resolveMediaRegion(img));
        }
        img.removeAttribute('src');
        img.classList.remove('opacity-100', 'is-loaded');
        img.classList.add('opacity-0', 'hidden');

        renderMediaPlaceholder({
            img,
            isAvatar,
            avatarWrap,
            avatarFallback,
            isCategoryIcon,
            categoryWrap,
            categoryFallback,
            tooltipText,
            altText,
            defaultLoadText,
            defaultMediaLabel,
            onLoad: () => {
                const card = img.previousElementSibling?.classList?.contains('data-saver-image-card') ? img.previousElementSibling : null;
                loadImage(img, card, avatarWrap, options.callbacks);
            }
        });
    });

    updateBlockedCounter(getBlockedCount());
    if (typeof options.callbacks?.ensureRegionLoadButtons === 'function') {
        options.callbacks.ensureRegionLoadButtons();
    }
}
