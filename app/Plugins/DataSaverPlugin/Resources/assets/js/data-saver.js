import {
    getSavedLevel,
    setSavedLevel,
    getEffectiveLevel,
    setEffectiveLevel,
    resolveAutoLevel,
    evaluateOptimization,
    applyLevelStyles
} from './modules/DataSaverLevelEvaluator.js';

import {
    getIntersectionObserver,
    activateSingleMedia,
    restoreMediaElements,
    applyEcoMode,
    adaptMediaElements,
    loadImage,
    loadImagesConcurrently
} from './modules/DataSaverMediaAdapter.js';

import {
    getBlockedCount,
    updateBlockedMediaCounter
} from './modules/DataSaverMediaMetrics.js';

import {
    openDatabase,
    saveThreadForOffline,
    getAllSavedThreads,
    deleteSavedThread
} from './modules/DataSaverOfflineStore.js';

import {
    initMediaRegions,
    restoreRegionMedia,
    resolveMediaRegion,
    getMediaRegionId,
    getBlockedImages,
    ensureRegionLoadButtons
} from './modules/DataSaverRegionManager.js';

import {
    startMediaObserver,
    stopMediaObserver
} from './modules/DataSaverMediaObserver.js';

import {
    syncAllControls,
    initEventListeners
} from './modules/DataSaverUI.js';

export function applyOptimizationLevel(level) {
    applyLevelStyles(level);

    startMediaObserver(refreshMedia);

    if (level === 'off') {
        restoreMediaElements(document, updateBlockedMediaCounter);
    } else if (level === 'low') {
        applyEcoMode(document, updateBlockedMediaCounter);
    } else {
        adaptMediaElements(document, true, createMediaOptions(level));
    }

    initMediaRegions('', loadImagesForRegion);
    syncAllControls(getSavedLevel(), level, getBlockedCount(), updateBlockedMediaCounter);
    dispatchLevelEvents(level);
}

function ensureI18nLoaded() {
    if (typeof window === 'undefined') return;
    if (window.DataSaverI18n && Object.keys(window.DataSaverI18n).length > 0) return;
    const el = document.getElementById('data-saver-i18n');
    if (el) {
        try {
            window.DataSaverI18n = JSON.parse(el.textContent || '{}');
        } catch {
            window.DataSaverI18n = {};
        }
    }
}

ensureI18nLoaded();

export function setLevel(lvl) {
    ensureI18nLoaded();
    setSavedLevel(lvl);
    evaluateOptimization(true, applyOptimizationLevel);
}

export function init() {
    ensureI18nLoaded();
    evaluateOptimization(true, applyOptimizationLevel);

    initEventListeners({
        onSetLevel: setLevel,
        onSaveThread: saveThreadForOffline,
        onHtmxSwap: () => {
            refreshMedia(document);
        },
        onSyncControls: () => {
            syncAllControls(getSavedLevel(), getEffectiveLevel(), getBlockedCount(), updateBlockedMediaCounter);
        },
        onRefreshMedia: (container) => {
            refreshMedia(container);
        },
        onNetworkChange: (isOffline) => {
            evaluateOptimization(isOffline, applyOptimizationLevel);
        }
    });
}

export function refreshMedia(scope = document) {
    const eff = getEffectiveLevel();
    if (eff === 'off') {
        restoreMediaElements(scope, updateBlockedMediaCounter);
    } else if (eff === 'low') {
        applyEcoMode(scope, updateBlockedMediaCounter);
    } else {
        adaptMediaElements(scope, false, createMediaOptions(eff));
    }
    initMediaRegions('', loadImagesForRegion);
}

export function processContainer(scope = document) {
    refreshMedia(scope);
}

function createMediaOptions(level) {
    return {
        effectiveLevel: level,
        resolveMediaRegion,
        getMediaRegionId,
        callbacks: {
            ensureRegionLoadButtons: (regionId = '') => ensureRegionLoadButtons(regionId, loadImagesForRegion)
        }
    };
}

function loadImagesForRegion(images, onComplete = null) {
    loadImagesConcurrently(images, onComplete, createMediaOptions(getEffectiveLevel()).callbacks);
}

function loadAllImages() {
    loadImagesForRegion(getBlockedImages());
}

function dispatchLevelEvents(level) {
    if (typeof window === 'undefined' || typeof window.CustomEvent !== 'function') return;
    const configured = getSavedLevel();
    const blockedCount = getBlockedCount();
    window.dispatchEvent(new CustomEvent('data-saver-level-changed', {
        detail: { level, configured, blockedCount }
    }));
    window.dispatchEvent(new CustomEvent('data-saver:change', {
        detail: { level: configured, appliedLevel: level, blockedCount }
    }));
}

if (typeof window !== 'undefined') {
    window.DataSaver = {
        init,
        setLevel,
        getLevel: getEffectiveLevel,
        getAppliedLevel: getEffectiveLevel,
        getConfiguredLevel: getSavedLevel,
        getRawLevel: getSavedLevel,
        getSavedLevel,
        getEffectiveLevel,
        getBlockedCount,
        applyOptimizationLevel,
        saveThreadForOffline,
        getAllSavedThreads,
        deleteSavedThread,
        restoreRegionMedia,
        activateSingleMedia,
        loadSingleMedia: loadImage,
        loadAllImages,
        syncControls: () => syncAllControls(getSavedLevel(), getEffectiveLevel(), getBlockedCount(), updateBlockedMediaCounter),
        restoreMediaElements: (scope) => restoreMediaElements(scope, updateBlockedMediaCounter),
        refreshMedia,
        processContainer
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
