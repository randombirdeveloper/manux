import { getEffectiveLevel } from './DataSaverLevelEvaluator.js';

let mediaObserver = null;
let refreshHandler = null;
let pendingRoots = new Set();
let refreshQueued = false;
let sourceGuardsInstalled = false;

const MEDIA_ATTRIBUTES = ['src', 'srcset', 'sizes', 'poster', 'style', 'href', 'xlink:href'];

function queueRefresh(root) {
    if (!root) return;
    const element = root.nodeType === 1 ? root : root.parentElement;
    const candidate = element?.matches?.('source') ? (element.closest('picture') || element.parentElement) : element;
    pendingRoots.add(candidate);
    if (refreshQueued) return;
    refreshQueued = true;
    queueMicrotask(() => {
        refreshQueued = false;
        const roots = Array.from(pendingRoots);
        pendingRoots = new Set();
        roots.forEach(candidate => {
            if (candidate?.isConnected && typeof refreshHandler === 'function') {
                refreshHandler(candidate);
            }
        });
    });
}

function shouldIntercept(element) {
    if (getEffectiveLevel() === 'off') {
        return false;
    }
    return Boolean(refreshHandler)
        && element.dataset?.manuallyLoaded !== '1'
        && !element.hasAttribute('data-no-data-saver')
        && !element.closest('[data-no-data-saver]');
}

function guardProperty(prototype, property, dataKey, predicate = null) {
    const descriptor = Object.getOwnPropertyDescriptor(prototype, property);
    if (!descriptor?.set || !descriptor.configurable) return;
    Object.defineProperty(prototype, property, {
        ...descriptor,
        set(value) {
            if (shouldIntercept(this) && (!predicate || predicate(this))) {
                this.dataset[dataKey] = String(value);
                queueRefresh(this);
                return;
            }
            descriptor.set.call(this, value);
        }
    });
}

function installSourceGuards() {
    if (sourceGuardsInstalled || typeof window === 'undefined') return;
    sourceGuardsInstalled = true;
    if (window.HTMLImageElement) {
        guardProperty(window.HTMLImageElement.prototype, 'src', 'originalSrc');
        guardProperty(window.HTMLImageElement.prototype, 'srcset', 'originalSrcset');
    }
    if (window.HTMLSourceElement) {
        guardProperty(window.HTMLSourceElement.prototype, 'srcset', 'srcset');
    }
    if (window.HTMLInputElement) {
        guardProperty(window.HTMLInputElement.prototype, 'src', 'src', element => element.type === 'image');
    }
    const originalSetAttribute = window.Element?.prototype?.setAttribute;
    if (!originalSetAttribute) return;
    window.Element.prototype.setAttribute = function(name, value) {
        const attribute = String(name).toLowerCase();
        if (shouldIntercept(this)) {
            if (this.tagName === 'IMG' && attribute === 'src') {
                this.dataset.originalSrc = String(value);
                queueRefresh(this);
                return;
            }
            if (this.tagName === 'IMG' && attribute === 'srcset') {
                this.dataset.originalSrcset = String(value);
                queueRefresh(this);
                return;
            }
            if (this.tagName === 'SOURCE' && attribute === 'srcset') {
                this.dataset.srcset = String(value);
                queueRefresh(this);
                return;
            }
            if (this.localName === 'image' && (attribute === 'href' || attribute === 'xlink:href')) {
                this.dataset.saverHref = String(value);
                queueRefresh(this);
                return;
            }
            if (this.tagName === 'INPUT' && this.type === 'image' && attribute === 'src') {
                this.dataset.src = String(value);
                queueRefresh(this);
                return;
            }
        }
        originalSetAttribute.call(this, name, value);
    };
}

export function startMediaObserver(handler) {
    refreshHandler = handler;
    installSourceGuards();
    if (mediaObserver || typeof MutationObserver === 'undefined' || typeof document === 'undefined') return;
    const root = document.documentElement || document.body;
    if (!root) return;
    mediaObserver = new MutationObserver(mutations => {
        mutations.forEach(mutation => {
            if (mutation.type === 'attributes') {
                queueRefresh(mutation.target);
                return;
            }
            mutation.addedNodes.forEach(node => {
                if (node.nodeType === 1) queueRefresh(node);
            });
        });
    });
    mediaObserver.observe(root, {
        subtree: true,
        childList: true,
        attributes: true,
        attributeFilter: MEDIA_ATTRIBUTES
    });
}

export function stopMediaObserver() {
    if (mediaObserver) {
        mediaObserver.disconnect();
        mediaObserver = null;
    }
    pendingRoots.clear();
    refreshQueued = false;
    refreshHandler = null;
}
