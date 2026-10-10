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
    adaptMediaElements,
    getBlockedCount,
    setBlockedCount,
    updateBlockedMediaCounter
} from './modules/DataSaverMediaAdapter.js';

import {
    openDatabase,
    saveThreadForOffline,
    getAllSavedThreads,
    deleteSavedThread
} from './modules/DataSaverOfflineStore.js';

import {
    initMediaRegions,
    restoreRegionMedia
} from './modules/DataSaverRegionManager.js';

import {
    syncAllControls,
    initEventListeners
} from './modules/DataSaverUI.js';

export function applyOptimizationLevel(level) {
    applyLevelStyles(level);

    if (level === 'off') {
        restoreMediaElements(document, updateBlockedMediaCounter);
    } else {
        adaptMediaElements(level, document, updateBlockedMediaCounter);
    }

    initMediaRegions();
    syncAllControls(getSavedLevel(), level, getBlockedCount(), updateBlockedMediaCounter);
}

export function setLevel(lvl) {
    setSavedLevel(lvl);
    evaluateOptimization(true, applyOptimizationLevel);
}

export function init() {
    evaluateOptimization(true, applyOptimizationLevel);

    initEventListeners({
        onSetLevel: setLevel,
        onSaveThread: saveThreadForOffline,
        onHtmxSwap: () => {
            const eff = getEffectiveLevel();
            if (eff !== 'off') {
                adaptMediaElements(eff, document, updateBlockedMediaCounter);
            }
            initMediaRegions();
        },
        onSyncControls: () => {
            syncAllControls(getSavedLevel(), getEffectiveLevel(), getBlockedCount(), updateBlockedMediaCounter);
        },
        onRefreshMedia: (container) => {
            const eff = getEffectiveLevel();
            if (eff !== 'off') {
                adaptMediaElements(eff, container, updateBlockedMediaCounter);
            }
        },
        onNetworkChange: (isOffline) => {
            evaluateOptimization(isOffline, applyOptimizationLevel);
        }
    });
}

export function refreshMedia(scope = document) {
    const eff = getEffectiveLevel();
    if (eff !== 'off') {
        adaptMediaElements(eff, scope, updateBlockedMediaCounter);
    }
    initMediaRegions();
}

export function processContainer(scope = document) {
    refreshMedia(scope);
}

if (typeof window !== 'undefined') {
    window.DataSaver = {
        init,
        setLevel,
        getSavedLevel,
        getEffectiveLevel,
        applyOptimizationLevel,
        saveThreadForOffline,
        getAllSavedThreads,
        deleteSavedThread,
        restoreRegionMedia,
        activateSingleMedia,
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
