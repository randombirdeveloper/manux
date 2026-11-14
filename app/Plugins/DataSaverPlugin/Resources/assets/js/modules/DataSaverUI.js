const LEVEL_MAP = ['off', 'low', 'medium', 'high'];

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

function getLevelLabel(level) {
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
    const translated = i18n[`level_${level}`];
    if (translated) return translated;
    const detailCard = document.querySelector('[data-saver-detail-card]');
    const detailLabel = detailCard?.getAttribute(`data-label-${level}`);
    if (detailLabel) return detailLabel;
    const tickLabel = document.querySelector(`[data-level-key="${level}"] .perf-slider-tick__label`)?.textContent?.trim();
    if (tickLabel) return tickLabel;
    const optionLabel = document.querySelector(`[data-saver-select] option[value="${level}"]`)?.textContent?.trim();
    if (optionLabel) return optionLabel;
    const badgeLabel = document.querySelector('[data-saver-badge]')?.textContent?.trim();
    return badgeLabel || level;
}

export function syncAllControls(configured, effective, blockedCount, updateBlockedCounterFn) {
    if (typeof document === 'undefined') return;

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
        badge.textContent = getLevelLabel(effective);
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
        const label = card.getAttribute(`data-label-${key}`) || getLevelLabel(key);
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

    if (typeof updateBlockedCounterFn === 'function') {
        updateBlockedCounterFn(blockedCount);
    }
}

let isInitialized = false;

export function initEventListeners(handlers = {}) {
    if (isInitialized || typeof document === 'undefined') return;
    isInitialized = true;

    document.addEventListener('input', (e) => {
        const slider = e.target.closest('[data-saver-slider], .data-saver-track-wrapper .perf-slider, .perf-slider');
        if (!slider || slider.closest('#feed-preferences-modal') || slider.classList.contains('feed-pref-slider') || slider.id === 'feed-pref-ratio') return;
        const val = parseInt(slider.value, 10);
        const targetLevel = LEVEL_MAP[val] || 'off';
        if (typeof handlers.onSetLevel === 'function') {
            handlers.onSetLevel(targetLevel);
        }
    });

    document.addEventListener('change', (e) => {
        const autoCheck = e.target.closest('[data-saver-auto-check]');
        if (autoCheck) {
            if (typeof handlers.onSetLevel === 'function') {
                handlers.onSetLevel(autoCheck.checked ? 'auto' : 'off');
            }
            return;
        }

        const radio = e.target.closest('[data-saver-radio]');
        if (radio && radio.checked) {
            if (typeof handlers.onSetLevel === 'function') {
                handlers.onSetLevel(radio.value);
            }
            return;
        }

        const slider = e.target.closest('[data-saver-slider], .data-saver-track-wrapper .perf-slider, .perf-slider');
        if (slider && !slider.closest('#feed-preferences-modal') && !slider.classList.contains('feed-pref-slider') && slider.id !== 'feed-pref-ratio') {
            const val = parseInt(slider.value, 10);
            const targetLevel = LEVEL_MAP[val] || 'off';
            if (typeof handlers.onSetLevel === 'function') {
                handlers.onSetLevel(targetLevel);
            }
            return;
        }

        const select = e.target.closest('#data-saver-level-select, [data-saver-select], select[name="data_saver_level"]');
        if (select) {
            if (typeof handlers.onSetLevel === 'function') {
                handlers.onSetLevel(select.value);
            }
            return;
        }
    });

    document.addEventListener('click', (e) => {
        const tick = e.target.closest('.perf-slider-tick');
        if (tick && !tick.closest('#feed-preferences-modal') && !tick.classList.contains('feed-slider-tick') && typeof tick.dataset.levelIdx !== 'undefined') {
            const tickIdx = parseInt(tick.dataset.levelIdx, 10);
            if (!isNaN(tickIdx) && LEVEL_MAP[tickIdx] && typeof handlers.onSetLevel === 'function') {
                handlers.onSetLevel(LEVEL_MAP[tickIdx]);
            }
            return;
        }

        const saveBtn = e.target.closest('.btn-save-offline-thread');
        if (saveBtn) {
            e.preventDefault();
            const threadId = parseInt(saveBtn.dataset.threadId, 10);
            if (threadId > 0 && typeof handlers.onSaveThread === 'function') {
                handlers.onSaveThread(threadId);
            }
        }
    });

    document.addEventListener('htmx:after:swap', () => {
        if (typeof handlers.onHtmxSwap === 'function') {
            handlers.onHtmxSwap();
        }
    });

    document.addEventListener('htmx:after:settle', () => {
        if (typeof handlers.onSyncControls === 'function') {
            handlers.onSyncControls();
        }
    });

    document.addEventListener('profile:tabLoaded', (e) => {
        const container = e.detail?.container || document;
        if (typeof handlers.onRefreshMedia === 'function') {
            handlers.onRefreshMedia(container);
        }
        if (typeof window !== 'undefined' && typeof window.initAvatarFallbacks === 'function') {
            window.initAvatarFallbacks(container);
        }
    });

    const conn = typeof navigator !== 'undefined' ? (navigator.connection || navigator.mozConnection || navigator.webkitConnection) : null;
    if (conn) {
        conn.addEventListener('change', () => {
            if (typeof handlers.onNetworkChange === 'function') {
                handlers.onNetworkChange(false);
            }
        });
    }

    if (typeof window !== 'undefined') {
        window.addEventListener('online', () => {
            if (typeof handlers.onNetworkChange === 'function') handlers.onNetworkChange(false);
        });
        window.addEventListener('offline', () => {
            if (typeof handlers.onNetworkChange === 'function') handlers.onNetworkChange(true);
        });
    }
}
