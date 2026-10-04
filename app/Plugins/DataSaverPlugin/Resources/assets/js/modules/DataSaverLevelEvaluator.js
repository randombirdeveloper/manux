const STORAGE_KEY = 'data_saver_level';
const LEVELS_ORDER = ['off', 'low', 'medium', 'high'];

let currentEffectiveLevel = 'off';
let hysteresisTimer = null;

export function getSavedLevel() {
    try {
        if (typeof localStorage === 'undefined') {
            return (typeof window !== 'undefined' && window.__appConfig?.themeDefaults?.optimization_default) || 'off';
        }
        return localStorage.getItem(STORAGE_KEY) || (typeof window !== 'undefined' && window.__appConfig?.themeDefaults?.optimization_default) || 'off';
    } catch (_) {
        return 'off';
    }
}

export function setSavedLevel(lvl) {
    try {
        if (typeof localStorage !== 'undefined') {
            localStorage.setItem(STORAGE_KEY, lvl);
        }
    } catch (_) {}
}

export function getEffectiveLevel() {
    return currentEffectiveLevel;
}

export function setEffectiveLevel(lvl) {
    currentEffectiveLevel = lvl;
}

export function resolveAutoLevel() {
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

export function evaluateOptimization(immediate = false, applyCallback = null) {
    const configured = getSavedLevel();
    let target = configured;
    if (configured === 'auto') {
        target = resolveAutoLevel();
    }

    const currentIdx = LEVELS_ORDER.indexOf(currentEffectiveLevel);
    const targetIdx = LEVELS_ORDER.indexOf(target);

    if (configured !== 'auto') {
        if (hysteresisTimer) {
            clearTimeout(hysteresisTimer);
            hysteresisTimer = null;
        }
        if (typeof applyCallback === 'function') {
            applyCallback(target);
        }
        return;
    }

    if (targetIdx >= currentIdx || immediate) {
        if (hysteresisTimer) {
            clearTimeout(hysteresisTimer);
            hysteresisTimer = null;
        }
        if (typeof applyCallback === 'function') {
            applyCallback(target);
        }
    } else if (targetIdx < currentIdx) {
        if (!hysteresisTimer) {
            hysteresisTimer = setTimeout(() => {
                hysteresisTimer = null;
                if (typeof applyCallback === 'function') {
                    applyCallback(target);
                }
            }, 15000);
        }
    }
}

export function pauseEffects(paused) {
    if (typeof document === 'undefined') return;
    const isReduced = paused || (typeof window !== 'undefined' && typeof window.matchMedia === 'function' && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    const animElements = document.querySelectorAll('.animate-spin, .animate-pulse, .animate-bounce, [class*="shimmer"]');
    animElements.forEach(el => {
        el.style.animationPlayState = isReduced ? 'paused' : 'running';
    });
}

export function applyLevelStyles(level) {
    if (typeof document === 'undefined') return;
    currentEffectiveLevel = level;
    const root = document.documentElement;
    if (!root) return;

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
}
