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
            adaptMediaElements();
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

    function restoreMediaElements() {
        const adaptedImages = document.querySelectorAll('img[data-data-saver-adapted], img[data-src], video[data-src], iframe[data-src], [data-bg-image]');
        adaptedImages.forEach(el => {
            const card = el.previousElementSibling?.classList.contains('data-saver-image-card')
                ? el.previousElementSibling
                : null;
            if (card) {
                card.remove();
            }
            activateSingleMedia(el);
            if (el.dataset.originalSrc) {
                el.setAttribute('src', el.dataset.originalSrc);
                delete el.dataset.originalSrc;
            }
            el.removeAttribute('data-data-saver-adapted');
            el.classList.remove('hidden');
        });
        const bulkBtn = document.getElementById('data-saver-bulk-bar');
        if (bulkBtn) bulkBtn.remove();
        updateBlockedCounter(0);
    }

    function applyEcoMode() {
        const videos = document.querySelectorAll('video');
        videos.forEach(v => {
            v.autoplay = false;
            v.preload = 'none';
        });

        const observer = getIntersectionObserver();
        const lazyElements = document.querySelectorAll('img[data-src], [data-bg-image]');
        lazyElements.forEach(el => {
            if (observer) {
                observer.observe(el);
            } else {
                activateSingleMedia(el);
            }
        });
        updateBlockedCounter(0);
    }

    function adaptMediaElements() {
        const isHigh = currentEffectiveLevel === 'high';
        const targets = document.querySelectorAll('.post-content img, .postbit-content img, [data-post-content] img, img[data-src]');
        let count = 0;

        targets.forEach(img => {
            if (img.closest('.site-header, .navbar, .brand') || img.hasAttribute('data-no-data-saver')) return;
            const isAvatar = img.classList.contains('avatar')
                || img.dataset.mediaType === 'avatar'
                || (typeof img.className === 'string' && img.className.includes('avatar'))
                || Boolean(img.closest('.discussion-row__avatar-col, .thread-card__avatar, .thread-row__avatar, .feed-card__avatar-link, .postbit__avatar-wrap, [class*="avatar"]'));
            if (isAvatar && !isHigh) {
                const observer = getIntersectionObserver();
                if (observer) observer.observe(img);
                else activateSingleMedia(img);
                return;
            }

            if (img.dataset.dataSaverAdapted) {
                count++;
                return;
            }

            const originalSrc = img.getAttribute('src') || img.dataset.src;
            if (!originalSrc || originalSrc.startsWith('data:')) return;

            img.dataset.dataSaverAdapted = '1';
            img.dataset.originalSrc = originalSrc;
            img.removeAttribute('src');

            const altText = img.getAttribute('alt') || '';
            const card = document.createElement('div');
            card.className = isAvatar
                ? 'data-saver-image-card data-saver-image-card--avatar'
                : 'data-saver-image-card data-saver-image-card--media';

            const tooltipText = isAvatar ? 'Görseli Yükle' : (altText ? `${altText} — Yükle` : 'Görseli Yükle');

            card.setAttribute('role', 'button');
            card.setAttribute('tabindex', '0');
            card.setAttribute('aria-label', tooltipText);

            if (isAvatar) {
                card.innerHTML = `
                    <i class="fa-solid fa-user" aria-hidden="true"></i>
                    <span class="data-saver-tooltip" role="tooltip">Görseli Yükle</span>
                    <span class="sr-only">${escapeHtml(altText || 'Avatar')}</span>
                    <button type="button" class="sr-only btn-load-single-image" tabindex="-1" aria-hidden="true"></button>
                `;
            } else {
                card.innerHTML = `
                    <i class="fa-solid fa-image text-xs text-primary/80" aria-hidden="true"></i>
                    <span class="text-xs text-muted font-medium truncate max-w-[200px]">${altText ? escapeHtml(altText) : 'Görsel'}</span>
                    <span class="data-saver-tooltip" role="tooltip">Görseli Yükle</span>
                    <span class="sr-only">${escapeHtml(altText)}</span>
                    <button type="button" class="sr-only btn-load-single-image" tabindex="-1" aria-hidden="true"></button>
                `;
            }

            img.classList.add('hidden');
            img.parentNode.insertBefore(card, img);

            const handleLoad = (e) => {
                if (e) e.stopPropagation();
                loadImage(img, card);
            };

            card.addEventListener('click', handleLoad);
            card.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    handleLoad(e);
                }
            });

            const loadBtn = card.querySelector('.btn-load-single-image');
            if (loadBtn) {
                loadBtn.addEventListener('click', handleLoad);
            }

            count++;
        });

        updateBlockedCounter(count);
        ensureBulkLoadButton();
    }

    function loadImage(img, card) {
        if (!img) return;
        const src = img.dataset.originalSrc || img.dataset.src;
        if (src) {
            img.src = src;
            if (img.dataset.srcset) img.srcset = img.dataset.srcset;
        }
        img.classList.remove('hidden');
        img.removeAttribute('data-data-saver-adapted');
        if (card && card.parentNode) {
            card.parentNode.removeChild(card);
        }
        const remaining = document.querySelectorAll('.data-saver-image-card').length;
        updateBlockedCounter(remaining);
    }

    function ensureBulkLoadButton() {
        const adaptedCards = document.querySelectorAll('.data-saver-image-card');
        if (adaptedCards.length <= 1) {
            const existing = document.getElementById('data-saver-bulk-bar');
            if (existing) existing.remove();
            return;
        }

        let bulkBar = document.getElementById('data-saver-bulk-bar');
        if (bulkBar) {
            const countSpan = bulkBar.querySelector('[data-bulk-count]');
            if (countSpan) countSpan.textContent = String(adaptedCards.length);
            return;
        }

        let container = document.querySelector('.thread-posts, .posts-container');
        if (!container) {
            container = document.querySelector('.site-main > .site-container, main > .site-container, .site-main > .container, main > .container, .site-container, .container');
        }
        if (!container) {
            container = document.querySelector('main');
        }
        if (!container) return;

        bulkBar = document.createElement('div');
        bulkBar.id = 'data-saver-bulk-bar';
        bulkBar.className = 'card status-card status-card--warning status-card--compact status-card--motion my-6 w-full';
        bulkBar.setAttribute('role', 'status');
        bulkBar.innerHTML = `
            <div class="status-card__icon-wrap" aria-hidden="true">
                <i class="fa-solid fa-bolt"></i>
            </div>
            <div class="status-card__content">
                <h4 class="status-card__title font-semibold text-sm">Veri Tasarrufu</h4>
                <div class="status-card__message text-xs text-muted">
                    Bu sayfada yüklenmemiş <strong data-bulk-count class="font-bold text-foreground">${adaptedCards.length}</strong> görsel ertelendi.
                </div>
            </div>
            <div class="status-card__actions">
                <button type="button" id="btn-load-all-images" class="btn btn--sm btn--primary flex items-center gap-1.5 font-medium">
                    <i class="fa-solid fa-download" aria-hidden="true"></i>
                    <span>Bu Sayfadaki Görselleri Yükle</span>
                </button>
            </div>
        `;

        const breadcrumb = container.querySelector('.breadcrumb-bar, .site-breadcrumbs, .breadcrumbs, [data-breadcrumb]');
        if (breadcrumb && breadcrumb.nextSibling) {
            container.insertBefore(bulkBar, breadcrumb.nextSibling);
        } else {
            container.insertBefore(bulkBar, container.firstChild);
        }

        document.getElementById('btn-load-all-images')?.addEventListener('click', () => {
            loadAllImagesConcurrently();
            bulkBar.classList.add('hidden');
        });
    }

    function loadAllImagesConcurrently() {
        const adaptedImages = Array.from(document.querySelectorAll('img[data-data-saver-adapted="1"]'));
        if (adaptedImages.length === 0) return;

        let activeCount = 0;
        let index = 0;

        function next() {
            while (activeCount < MAX_CONCURRENT_DOWNLOADS && index < adaptedImages.length) {
                const img = adaptedImages[index++];
                const card = img.previousElementSibling?.classList.contains('data-saver-image-card')
                    ? img.previousElementSibling
                    : null;

                activeCount++;
                const temp = new Image();
                temp.onload = () => {
                    loadImage(img, card);
                    activeCount--;
                    next();
                };
                temp.onerror = () => {
                    activeCount--;
                    if (card) {
                        const btn = card.querySelector('.btn-load-single-image');
                        if (btn) btn.textContent = 'Yeniden Dene';
                    }
                    next();
                };
                temp.src = img.dataset.originalSrc || img.dataset.src;
            }
        }

        next();
    }

    function getBlockedCount() {
        return document.querySelectorAll('.data-saver-image-card').length;
    }

    function updateBlockedCounter(count) {
        const counters = document.querySelectorAll('[data-saver-blocked-counter]');
        counters.forEach(counter => {
            if (count > 0) {
                const tpl = counter.dataset.template || ':count medya engellendi';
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

        document.querySelectorAll('[data-saver-slider], .perf-slider').forEach(slider => {
            if (slider.value !== String(idx)) {
                slider.value = String(idx);
            }
            slider.style.setProperty('--slider-fill', fillPercent + '%');
        });

        document.querySelectorAll('[data-saver-track-fill]').forEach(fill => {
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

        document.querySelectorAll('.perf-slider-tick').forEach(tick => {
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
            const slider = e.target.closest('[data-saver-slider], .perf-slider');
            if (!slider) return;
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

            const slider = e.target.closest('[data-saver-slider], .perf-slider');
            if (slider) {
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
            if (tick) {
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

        document.addEventListener('htmx:afterSwap', () => {
            evaluateOptimization(false);
            syncAllControls();
        });

        document.addEventListener('htmx:afterSettle', () => {
            syncAllControls();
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

            const res = await fetch(`/api/v1/threads/${threadId}/offline?page=1`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) throw new Error('API request failed');

            const payload = await res.json();
            const tx = db.transaction(STORE_NAME, 'readwrite');
            const store = tx.objectStore(STORE_NAME);

            store.put({
                id: threadId,
                title: payload.thread?.title || 'Konu',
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
        syncControls: syncAllControls
    };
})();
