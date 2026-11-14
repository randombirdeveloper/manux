(function() {
    'use strict';

    const STORAGE_KEY = 'data_saver_level';
    const DB_NAME = 'forum-offline';
    const DB_VERSION = 2;
    const STORE_NAME = 'threads';
    const MAX_ITEMS = 50;
    const MAX_CONCURRENT_DOWNLOADS = 3;

    let currentEffectiveLevel = 'off';
    let hysteresisTimer = null;
    let dbInstance = null;
    let ioObserver = null;
    let isInitialized = false;
    let mediaRegionSequence = 0;

    const MEDIA_REGION_SELECTOR = '[data-data-saver-region], [role="dialog"], .notification-drawer, .forum-sidebar, .site-container, .container, .site-main > .site-container, .site-main, .site-footer, main, footer';

    function getSavedLevel() {
        try {
            return localStorage.getItem(STORAGE_KEY) || (window.__appConfig?.themeDefaults?.optimization_default) || 'off';
        } catch (_) {
            return 'off';
        }
    }

    function resolveAutoLevel() {
        if (typeof navigator === 'undefined') return 'off';
        if (navigator.onLine === false) return 'high';
        const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
        if (conn) {
            if (conn.saveData) return 'high';
            if (conn.effectiveType === 'slow-2g' || conn.effectiveType === '2g') return 'high';
            if (conn.effectiveType === '3g') return 'medium';
        }
        return 'off';
    }

    function evaluateOptimization(immediate = false) {
        const configured = getSavedLevel();
        let target = configured;
        if (configured === 'auto') {
            target = resolveAutoLevel();
        }

        const levelsOrder = ['off', 'low', 'medium', 'high'];
        const currentIdx = levelsOrder.indexOf(currentEffectiveLevel);
        const targetIdx = levelsOrder.indexOf(target);

        if (configured !== 'auto') {
            if (hysteresisTimer) {
                clearTimeout(hysteresisTimer);
                hysteresisTimer = null;
            }
            applyLevel(target);
            return;
        }

        if (targetIdx >= currentIdx || immediate) {
            if (hysteresisTimer) {
                clearTimeout(hysteresisTimer);
                hysteresisTimer = null;
            }
            applyLevel(target);
        } else if (targetIdx < currentIdx) {
            if (!hysteresisTimer) {
                hysteresisTimer = setTimeout(() => {
                    hysteresisTimer = null;
                    applyLevel(target);
                }, 15000);
            }
        }
    }

    function applyLevel(level) {
        currentEffectiveLevel = level;
        const root = document.documentElement;

        root.classList.remove('data-saver-low', 'data-saver-medium', 'data-saver-high');
        if (level !== 'off') {
            root.classList.add(`data-saver-${level}`);
        }

        if (level === 'high') {
            root.style.setProperty('--transition-fast', '0s');
            root.style.setProperty('--transition-normal', '0s');
            root.style.setProperty('--transition-slow', '0s');
            pauseEffects(true);
        } else {
            root.style.removeProperty('--transition-fast');
            root.style.removeProperty('--transition-normal');
            root.style.removeProperty('--transition-slow');
            pauseEffects(false);
        }

        if (level === 'medium' || level === 'high') {
            adaptMediaElements(document, true);
        } else if (level === 'low') {
            applyEcoMode();
        } else {
            restoreMediaElements();
        }

        syncAllControls();

        const blockedCount = getBlockedCount();
        window.dispatchEvent(new CustomEvent('data-saver-level-changed', {
            detail: { level: currentEffectiveLevel, configured: getSavedLevel(), blockedCount }
        }));
        window.dispatchEvent(new CustomEvent('data-saver:change', {
            detail: { level: getSavedLevel(), appliedLevel: currentEffectiveLevel, blockedCount }
        }));
    }

    function pauseEffects(paused) {
        const isReduced = paused || (typeof window.matchMedia === 'function' && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
        const animElements = document.querySelectorAll('.animate-spin, .animate-pulse, .animate-bounce, [class*="shimmer"]');
        animElements.forEach(el => {
            el.style.animationPlayState = isReduced ? 'paused' : 'running';
        });
    }

    function getIntersectionObserver() {
        if (!ioObserver && typeof IntersectionObserver !== 'undefined') {
            ioObserver = new IntersectionObserver((entries, obs) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const target = entry.target;
                        obs.unobserve(target);
                        activateSingleMedia(target);
                    }
                });
            }, { rootMargin: '200px 0px' });
        }
        return ioObserver;
    }

    function activateSingleMedia(el) {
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

    function restoreMediaElements(scope) {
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
            updateBlockedCounter(0);
        }
        if (typeof window !== 'undefined' && typeof window.initAvatarFallbacks === 'function') {
            window.initAvatarFallbacks(root);
        }
    }

    function applyEcoMode(scope) {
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
        if (root === document) {
            updateBlockedCounter(0);
        }
    }

    function adaptMediaElements(scope, force = false) {
        const root = (scope && typeof scope.querySelectorAll === 'function') ? scope : document;
        const isHigh = currentEffectiveLevel === 'high';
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
            const tooltipText = img.getAttribute('data-load-text') || (isAvatar ? 'Görseli Yükle' : (altText ? `${altText} — Yükle` : 'Görseli Yükle'));

            const avatarWrap = img.closest('.thread-card__avatar-col, .thread-row__avatar-col, .discussion-row__avatar-col, .user-avatar-wrap, .profile-avatar-wrap, .profile-thread-item__avatar, .profile-user-card__avatar, .blog-card__author, .blog-article__author, .blog-comment__avatar-wrap, .blog-hero-slide__author, [data-user-avatar]') || (img.parentElement && !img.parentElement.classList.contains('thread-card__body') && !img.parentElement.classList.contains('thread-row') && !img.parentElement.classList.contains('thread-card') ? img.parentElement : null);
            const avatarFallback = avatarWrap ? avatarWrap.querySelector('[data-avatar-fallback], .avatar-fallback, .user-avatar-fallback, .blog-card__author-avatar--initial, .blog-hero-slide__author-avatar--initial, .blog-article__author-avatar--initial, .blog-comment__avatar--initial') : null;

            img.dataset.dataSaverAdapted = '1';
            img.dataset.originalSrc = originalSrc;
            img.dataset.saverRegionId = getMediaRegionId(resolveMediaRegion(img));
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
                            loadImage(img, null, avatarWrap);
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

                const fallbackTooltip = isAvatar ? 'Görseli Yükle' : (altText ? `${altText} — Yükle` : 'Görseli Yükle');
                const tooltipContent = tooltipText || fallbackTooltip;
                const isFlag = Boolean(
                    img.classList.contains('lang-btn__flag') ||
                    img.classList.contains('language-selection-btn__flag') ||
                    img.closest('.lang-btn, .language-selection-btn, .language-selection-area')
                );
                if (isFlag) {
                    card.classList.add('data-saver-image-card--flag');
                }

                if (isAvatar) {
                    card.innerHTML = `
                        <i class="fa-solid fa-user" aria-hidden="true"></i>
                        <span class="data-saver-tooltip" role="tooltip">${escapeHtml(tooltipContent)}</span>
                        <span class="sr-only">${escapeHtml(altText || 'Avatar')}</span>
                        <button type="button" class="sr-only btn-load-single-image" tabindex="-1" aria-hidden="true"></button>
                    `;
                } else if (isFlag) {
                    card.innerHTML = `
                        <i class="fa-solid fa-image text-xs text-primary/80" aria-hidden="true"></i>
                        <span class="data-saver-tooltip" role="tooltip">${escapeHtml(tooltipContent)}</span>
                        <span class="sr-only">${escapeHtml(altText || 'Flag')}</span>
                        <button type="button" class="sr-only btn-load-single-image" tabindex="-1" aria-hidden="true"></button>
                    `;
                } else {
                    card.innerHTML = `
                        <i class="fa-solid fa-image text-xs text-primary/80" aria-hidden="true"></i>
                        <span class="text-xs text-muted font-medium truncate max-w-[200px]">${altText ? escapeHtml(altText) : 'Görsel'}</span>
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
                    loadImage(img, card, avatarWrap);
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
        ensureRegionLoadButtons();
    }

    function refreshMedia(scope) {
        const root = (scope && typeof scope.querySelectorAll === 'function') ? scope : document;
        if (currentEffectiveLevel === 'medium' || currentEffectiveLevel === 'high') {
            adaptMediaElements(root);
        } else if (currentEffectiveLevel === 'low') {
            applyEcoMode(root);
        } else {
            restoreMediaElements(root);
        }
    }

    function loadImage(img, card, avatarWrap) {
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
        ensureRegionLoadButtons(regionId);
        if (typeof window !== 'undefined' && typeof window.initAvatarFallbacks === 'function') {
            window.initAvatarFallbacks(wrap || img.parentElement || document);
        }
    }

    function resolveMediaRegion(img) {
        const customRegion = img.closest('[data-data-saver-region], [role="dialog"], .notification-drawer, .forum-sidebar');
        if (customRegion) {
            return customRegion;
        }

        const container = img.closest('.site-container, .container');
        if (container) {
            return container;
        }

        const mainOrFooter = img.closest('.site-main, .site-footer, main, footer');
        if (mainOrFooter) {
            const innerContainer = mainOrFooter.querySelector('.site-container, .container');
            if (innerContainer) {
                return innerContainer;
            }
            return mainOrFooter;
        }

        return document.querySelector('.site-container, .container, .site-main, main') || document.body;
    }

    function getMediaRegionId(region) {
        if (!region.dataset.saverRegionId) {
            mediaRegionSequence++;
            region.dataset.saverRegionId = `media-region-${mediaRegionSequence}`;
        }
        return region.dataset.saverRegionId;
    }

    function getBlockedImages(regionId = '') {
        return Array.from(document.querySelectorAll('img[data-data-saver-adapted="1"]')).filter(img => {
            return regionId === '' || img.dataset.saverRegionId === regionId;
        });
    }

    function ensureRegionLoadButtons(changedRegionId = '') {
        const groups = new Map();
        getBlockedImages().forEach(img => {
            const region = resolveMediaRegion(img);
            const regionId = img.dataset.saverRegionId || getMediaRegionId(region);
            img.dataset.saverRegionId = regionId;
            if (!groups.has(regionId)) groups.set(regionId, { region, images: [] });
            groups.get(regionId).images.push(img);
        });

        document.querySelectorAll('[data-saver-region-bar]').forEach(bar => {
            const regionId = bar.dataset.saverRegionBar || '';
            if (!groups.has(regionId)) bar.remove();
        });

        groups.forEach(({ region, images }, regionId) => {
            if (changedRegionId !== '' && changedRegionId !== regionId) return;
            let regionBar = document.querySelector(`[data-saver-region-bar="${regionId}"]`);
            if (!regionBar) {
                regionBar = createRegionLoadButton(regionId);
                region.insertBefore(regionBar, region.firstChild);
            }
            syncBulkBarContent(regionBar, images.length);
            if (regionBar.dataset.loading !== '1') regionBar.classList.remove('hidden');
        });
    }

    function createRegionLoadButton(regionId) {
        const regionBar = document.createElement('div');
        regionBar.className = 'data-saver-region-bar card status-card status-card--warning status-card--compact status-card--motion my-6 w-full';
        regionBar.dataset.saverRegionBar = regionId;
        regionBar.setAttribute('role', 'status');
        regionBar.innerHTML = `
            <div class="status-card__icon-wrap" aria-hidden="true">
                <i class="fa-solid fa-bolt"></i>
            </div>
            <div class="status-card__content">
                <h4 class="status-card__title font-semibold text-sm" data-bulk-title></h4>
                <div class="status-card__message text-xs text-muted" data-bulk-message></div>
            </div>
            <div class="status-card__actions">
                <button type="button" data-load-region-media class="btn btn--sm btn--primary flex items-center gap-1.5 font-medium">
                    <i class="fa-solid fa-download" aria-hidden="true"></i>
                    <span data-bulk-action></span>
                </button>
            </div>
        `;
        regionBar.querySelector('[data-load-region-media]')?.addEventListener('click', () => {
            regionBar.dataset.loading = '1';
            regionBar.classList.add('hidden');
            loadImagesConcurrently(getBlockedImages(regionId), () => {
                delete regionBar.dataset.loading;
                ensureRegionLoadButtons(regionId);
            });
        });
        return regionBar;
    }

    function syncBulkBarContent(bulkBar, count) {
        const source = document.querySelector('[data-data-saver-container]');
        const counter = document.querySelector('[data-saver-blocked-counter]');
        const template = source?.dataset.blockedTemplate || counter?.dataset.template || ':count';
        const titleEl = bulkBar.querySelector('[data-bulk-title]');
        const messageEl = bulkBar.querySelector('[data-bulk-message]');
        const actionEl = bulkBar.querySelector('[data-bulk-action]');

        if (titleEl) titleEl.textContent = source?.dataset.bulkTitle || '';
        if (messageEl) messageEl.textContent = template.replace(':count', String(count));
        if (actionEl) actionEl.textContent = source?.dataset.loadPageMedia || '';
    }

    function loadImagesConcurrently(adaptedImages, onComplete = null) {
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
                    loadImage(img, card, wrap);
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

    function loadAllImagesConcurrently() {
        loadImagesConcurrently(getBlockedImages());
    }

    function getBlockedCount() {
        return document.querySelectorAll('.data-saver-image-card, [data-saver-avatar-deferred]').length;
    }

    function updateBlockedCounter(count) {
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

    const LEVEL_MAP = ['off', 'low', 'medium', 'high'];
    const LEVEL_LABELS = {
        off: 'Kapalı',
        low: 'Eko',
        medium: 'Dengeli',
        high: 'Maksimum',
        auto: 'Otomatik'
    };
    const LEVEL_ICONS = {
        off: 'fa-solid fa-circle-check',
        low: 'fa-solid fa-leaf',
        medium: 'fa-solid fa-scale-balanced',
        high: 'fa-solid fa-shield-halved',
        auto: 'fa-solid fa-wand-magic-sparkles'
    };
    const LEVEL_VARIANTS = {
        off: 'neutral',
        low: 'info',
        medium: 'primary',
        high: 'danger',
        auto: 'purple'
    };

    function setSavedLevel(lvl) {
        try {
            localStorage.setItem(STORAGE_KEY, lvl);
        } catch (_) {}
        evaluateOptimization(lvl !== 'auto');
        syncAllControls();
    }

    function syncAllControls() {
        const configured = getSavedLevel();
        const effective = currentEffectiveLevel;
        const idx = Math.max(0, LEVEL_MAP.indexOf(configured === 'auto' ? effective : configured));
        const fillPercent = (idx / (LEVEL_MAP.length - 1)) * 100;

        document.querySelectorAll('[data-saver-slider], .data-saver-track-wrapper .perf-slider').forEach(slider => {
            if (slider.closest('#feed-preferences-modal') || slider.classList.contains('feed-pref-slider') || slider.id === 'feed-pref-ratio') return;
            if (slider.value !== String(idx)) {
                slider.value = String(idx);
            }
            slider.style.setProperty('--slider-fill', fillPercent + '%');
        });

        document.querySelectorAll('[data-saver-track-fill]').forEach(fill => {
            if (fill.closest('#feed-preferences-modal') || fill.classList.contains('feed-track-fill') || fill.id === 'feed-ratio-fill') return;
            fill.style.width = fillPercent + '%';
        });

        document.querySelectorAll('#data-saver-level-select, [data-saver-select]').forEach(sel => {
            if (sel.value !== configured) {
                sel.value = configured;
            }
        });

        document.querySelectorAll('[data-saver-radio]').forEach(radio => {
            radio.checked = (radio.value === configured);
        });

        document.querySelectorAll('[data-saver-auto-check]').forEach(chk => {
            chk.checked = (configured === 'auto');
        });

        document.querySelectorAll('.data-saver-track-wrapper').forEach(wrap => {
            wrap.classList.toggle('is-disabled', configured === 'auto');
        });

        document.querySelectorAll('#data-saver-effective-badge, [data-saver-badge]').forEach(badge => {
            badge.textContent = LEVEL_LABELS[effective] || effective;
            ['badge--neutral', 'badge--info', 'badge--primary', 'badge--warning', 'badge--danger', 'badge--purple', 'badge--subtle'].forEach(cls => {
                badge.classList.remove(cls);
            });
            const variant = LEVEL_VARIANTS[effective] || 'primary';
            badge.classList.add(`badge--${variant}`);
        });

        document.querySelectorAll('.data-saver-track-wrapper .perf-slider-tick, .perf-slider-tick[data-level-idx]').forEach(tick => {
            if (tick.closest('#feed-preferences-modal') || tick.classList.contains('feed-slider-tick')) return;
            const tickIdx = parseInt(tick.dataset.levelIdx, 10);
            if (!isNaN(tickIdx)) {
                tick.classList.toggle('active', tickIdx === idx);
            }
        });

        document.querySelectorAll('[data-saver-detail-card]').forEach(card => {
            const key = configured === 'auto' ? 'auto' : (LEVEL_MAP[idx] || 'off');
            const statusCard = card.classList.contains('status-card') ? card : card.querySelector('.status-card');
            const titleEl = card.querySelector('[data-saver-detail-title], .status-card__title');
            const descEl = card.querySelector('[data-saver-detail-desc], .status-card__message');
            const iconEl = card.querySelector('[data-saver-detail-icon], .status-card__icon-wrap');
            const label = card.getAttribute(`data-label-${key}`) || LEVEL_LABELS[key] || key;
            const desc = card.getAttribute(`data-desc-${key}`) || '';
            if (titleEl) titleEl.textContent = label;
            if (descEl) descEl.textContent = desc;
            if (iconEl) {
                const iconClass = LEVEL_ICONS[key] || 'fa-solid fa-circle-info';
                iconEl.innerHTML = `<i class="${iconClass}"></i>`;
            }
            if (statusCard) {
                ['neutral', 'info', 'primary', 'warning', 'danger', 'purple', 'success'].forEach(v => {
                    statusCard.classList.remove(`status-card--${v}`, `badge--${v}`);
                });
                const variant = LEVEL_VARIANTS[key] || 'neutral';
                statusCard.classList.add(`status-card--${variant}`, `badge--${variant}`);
            }
        });

        updateBlockedCounter(getBlockedCount());
    }

    function initListeners() {
        if (isInitialized) return;
        isInitialized = true;

        document.addEventListener('input', (e) => {
            const slider = e.target.closest('[data-saver-slider], .data-saver-track-wrapper .perf-slider, .perf-slider');
            if (!slider || slider.closest('#feed-preferences-modal') || slider.classList.contains('feed-pref-slider') || slider.id === 'feed-pref-ratio') return;
            const val = parseInt(slider.value, 10);
            const targetLevel = LEVEL_MAP[val] || 'off';
            setSavedLevel(targetLevel);
        });

        document.addEventListener('change', (e) => {
            const autoCheck = e.target.closest('[data-saver-auto-check]');
            if (autoCheck) {
                setSavedLevel(autoCheck.checked ? 'auto' : 'off');
                return;
            }

            const radio = e.target.closest('[data-saver-radio]');
            if (radio && radio.checked) {
                setSavedLevel(radio.value);
                return;
            }

            const slider = e.target.closest('[data-saver-slider], .data-saver-track-wrapper .perf-slider, .perf-slider');
            if (slider && !slider.closest('#feed-preferences-modal') && !slider.classList.contains('feed-pref-slider') && slider.id !== 'feed-pref-ratio') {
                const val = parseInt(slider.value, 10);
                const targetLevel = LEVEL_MAP[val] || 'off';
                setSavedLevel(targetLevel);
                return;
            }

            const select = e.target.closest('#data-saver-level-select, [data-saver-select], select[name="data_saver_level"]');
            if (select) {
                setSavedLevel(select.value);
                return;
            }
        });

        document.addEventListener('click', (e) => {
            const tick = e.target.closest('.perf-slider-tick');
            if (tick && !tick.closest('#feed-preferences-modal') && !tick.classList.contains('feed-slider-tick') && typeof tick.dataset.levelIdx !== 'undefined') {
                const tickIdx = parseInt(tick.dataset.levelIdx, 10);
                if (!isNaN(tickIdx) && LEVEL_MAP[tickIdx]) {
                    setSavedLevel(LEVEL_MAP[tickIdx]);
                }
                return;
            }

            const saveBtn = e.target.closest('.btn-save-offline-thread');
            if (saveBtn) {
                e.preventDefault();
                const threadId = parseInt(saveBtn.dataset.threadId, 10);
                if (threadId > 0) {
                    saveThreadForOffline(threadId);
                }
            }
        });

        document.addEventListener('htmx:after:swap', () => {
            evaluateOptimization(false);
            syncAllControls();
        });

        document.addEventListener('htmx:after:settle', () => {
            syncAllControls();
        });

        document.addEventListener('profile:tabLoaded', (e) => {
            const container = e.detail?.container || document;
            refreshMedia(container);
            if (typeof window !== 'undefined' && typeof window.initAvatarFallbacks === 'function') {
                window.initAvatarFallbacks(container);
            }
        });

        const conn = typeof navigator !== 'undefined' ? (navigator.connection || navigator.mozConnection || navigator.webkitConnection) : null;
        if (conn) {
            conn.addEventListener('change', () => {
                if (getSavedLevel() === 'auto') {
                    evaluateOptimization(false);
                }
            });
        }

        if (typeof window !== 'undefined') {
            window.addEventListener('online', () => {
                if (getSavedLevel() === 'auto') evaluateOptimization(false);
            });
            window.addEventListener('offline', () => {
                if (getSavedLevel() === 'auto') evaluateOptimization(true);
            });
        }
    }

    function openDatabase() {
        if (dbInstance) return Promise.resolve(dbInstance);

        return new Promise((resolve, reject) => {
            const req = indexedDB.open(DB_NAME, DB_VERSION);
            req.onupgradeneeded = (e) => {
                const db = e.target.result;
                if (e.oldVersion < 2) {
                    if (db.objectStoreNames.contains('offline_pages')) {
                        db.deleteObjectStore('offline_pages');
                    }
                    if (db.objectStoreNames.contains('dom_cache')) {
                        db.deleteObjectStore('dom_cache');
                    }
                }
                if (!db.objectStoreNames.contains(STORE_NAME)) {
                    db.createObjectStore(STORE_NAME, { keyPath: 'id' });
                }
            };
            req.onsuccess = () => {
                dbInstance = req.result;
                resolve(dbInstance);
            };
            req.onerror = () => reject(req.error);
        });
    }

    function notify(text, icon = 'info') {
        if (typeof window.AppNotify?.toast === 'function') {
            window.AppNotify.toast(text, icon);
            return;
        }
        if (typeof window.Swal !== 'undefined' && typeof window.Swal.fire === 'function') {
            window.Swal.fire({
                title: text,
                icon: icon,
                timer: 3000,
                showConfirmButton: false,
                toast: true,
                position: 'top-end'
            });
            return;
        }
        window.dispatchEvent(new CustomEvent('data-saver-notification', { detail: { message: text, type: icon } }));
    }

    async function saveThreadForOffline(threadId) {
        try {
            const db = await openDatabase();
            const count = await getSavedThreadsCount(db);
            if (count >= MAX_ITEMS) {
                notify('Çevrimdışı depolama kotası doldu (Maksimum 50 sayfa).', 'warning');
                return;
            }

            const offlineTpl = window.__appConfig?.api?.threadOfflineTemplate || '';
            if (!offlineTpl) return;
            const res = await fetch(offlineTpl.replace(':id', String(threadId)) + '?page=1', {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) throw new Error('API request failed');

            const payload = await res.json();
            const tx = db.transaction(STORE_NAME, 'readwrite');
            const store = tx.objectStore(STORE_NAME);

            store.put({
                id: threadId,
                title: payload.thread?.title || '',
                savedAt: new Date().toISOString(),
                payload: payload
            });

            await new Promise((resolve, reject) => {
                tx.oncomplete = resolve;
                tx.onerror = () => reject(tx.error);
            });

            notify('Konu çevrimdışı okuma için kaydedildi.', 'success');
        } catch (_) {
            notify('Konu çevrimdışı kaydedilemedi.', 'error');
        }
    }

    function getSavedThreadsCount(db) {
        return new Promise((resolve) => {
            const tx = db.transaction(STORE_NAME, 'readonly');
            const store = tx.objectStore(STORE_NAME);
            const req = store.count();
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => resolve(0);
        });
    }

    function getAllSavedThreads() {
        return openDatabase().then(db => {
            return new Promise((resolve) => {
                const tx = db.transaction(STORE_NAME, 'readonly');
                const store = tx.objectStore(STORE_NAME);
                const req = store.getAll();
                req.onsuccess = () => resolve(req.result || []);
                req.onerror = () => resolve([]);
            });
        });
    }

    function deleteSavedThread(threadId) {
        return openDatabase().then(db => {
            return new Promise((resolve) => {
                const tx = db.transaction(STORE_NAME, 'readwrite');
                const store = tx.objectStore(STORE_NAME);
                const req = store.delete(threadId);
                req.onsuccess = resolve;
                req.onerror = () => reject(req.error);
            });
        });
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    initListeners();
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            evaluateOptimization(true);
            syncAllControls();
        });
    } else {
        evaluateOptimization(true);
        syncAllControls();
    }

    window.DataSaver = {
        getLevel: () => currentEffectiveLevel,
        getAppliedLevel: () => currentEffectiveLevel,
        getConfiguredLevel: getSavedLevel,
        getRawLevel: getSavedLevel,
        getBlockedCount: getBlockedCount,
        setLevel: setSavedLevel,
        getAllSavedThreads,
        deleteSavedThread,
        saveThreadForOffline,
        loadAllImages: loadAllImagesConcurrently,
        loadSingleMedia: loadImage,
        syncControls: syncAllControls,
        refreshMedia: refreshMedia,
        processContainer: refreshMedia
    };
})();
