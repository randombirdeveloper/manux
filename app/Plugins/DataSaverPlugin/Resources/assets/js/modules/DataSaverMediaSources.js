export function queryIncludingRoot(scope, selector) {
    const root = (scope && typeof scope.querySelectorAll === 'function') ? scope : document;
    const elements = Array.from(root.querySelectorAll(selector));
    if (root.nodeType === 1 && typeof root.matches === 'function' && root.matches(selector)) {
        elements.unshift(root);
    }
    return elements;
}

export function isExemptMedia(el) {
    return el.hasAttribute('data-no-data-saver') || Boolean(el.closest('[data-no-data-saver], #profile-avatar-picker-modal.hidden, #profile-cover-picker-panel.hidden'));
}

export function isInlineSource(value) {
    return !value || value.startsWith('data:') || value.startsWith('blob:');
}

function capturePictureSources(img) {
    const picture = img.closest('picture');
    if (!picture) return;
    picture.querySelectorAll('source').forEach(source => {
        const srcset = source.getAttribute('srcset') || source.dataset.srcset;
        if (srcset && !source.dataset.saverOriginalSrcset) source.dataset.saverOriginalSrcset = srcset;
        const sizes = source.getAttribute('sizes');
        if (sizes && !source.dataset.saverOriginalSizes) source.dataset.saverOriginalSizes = sizes;
        source.removeAttribute('srcset');
        source.removeAttribute('sizes');
    });
}

function restorePictureSources(img, cleanup) {
    const picture = img.closest('picture');
    if (!picture) return;
    picture.querySelectorAll('source').forEach(source => {
        const srcset = source.dataset.saverOriginalSrcset || source.dataset.srcset;
        if (srcset) source.setAttribute('srcset', srcset);
        if (source.dataset.saverOriginalSizes) source.setAttribute('sizes', source.dataset.saverOriginalSizes);
        if (cleanup) {
            delete source.dataset.saverOriginalSrcset;
            delete source.dataset.saverOriginalSizes;
            delete source.dataset.srcset;
        }
    });
}

export function captureResponsiveImage(img) {
    capturePictureSources(img);
    const srcset = img.getAttribute('srcset') || img.dataset.srcset;
    if (srcset && !img.dataset.originalSrcset) img.dataset.originalSrcset = srcset;
    const sizes = img.getAttribute('sizes');
    if (sizes && !img.dataset.originalSizes) img.dataset.originalSizes = sizes;
    img.removeAttribute('srcset');
    img.removeAttribute('sizes');
}

export function restoreResponsiveImage(img, cleanup = false) {
    restorePictureSources(img, cleanup);
    const srcset = img.dataset.originalSrcset || img.dataset.srcset;
    if (srcset) img.setAttribute('srcset', srcset);
    if (img.dataset.originalSizes) img.setAttribute('sizes', img.dataset.originalSizes);
    if (cleanup) {
        delete img.dataset.originalSrcset;
        delete img.dataset.originalSizes;
        delete img.dataset.srcset;
    }
}

export function captureBackgroundImages(scope, force = false) {
    queryIncludingRoot(scope, '[data-bg-image], [data-bg-image-style], [style*="url("]').forEach(el => {
        if (isExemptMedia(el) || (!force && el.dataset.manuallyLoaded === '1')) return;
        const backgroundImage = el.style?.backgroundImage || '';
        if (backgroundImage && backgroundImage !== 'none' && !el.dataset.bgImageStyle) {
            el.dataset.bgImageStyle = backgroundImage;
            el.style.backgroundImage = 'none';
        }
        el.dataset.saverNonvisualDeferred = '1';
        el.dataset.dataSaverAdapted = '1';
    });
}

export function captureAuxiliaryImages(scope, force = false) {
    const selector = 'svg image[href], svg image[xlink\\:href], input[type="image"][src], [data-saver-href], [data-saver-input-image][data-src]';
    queryIncludingRoot(scope, selector).forEach(el => {
        if (isExemptMedia(el) || (!force && el.dataset.manuallyLoaded === '1')) return;
        if (el.localName === 'image') {
            const href = el.getAttribute('href') || el.getAttribute('xlink:href') || el.dataset.saverHref;
            if (isInlineSource(href)) return;
            el.dataset.saverHref = href;
            el.removeAttribute('href');
            el.removeAttribute('xlink:href');
        } else {
            const src = el.getAttribute('src') || el.dataset.src;
            if (isInlineSource(src)) return;
            el.dataset.src = src;
            el.removeAttribute('src');
        }
        el.dataset.saverNonvisualDeferred = '1';
        el.dataset.dataSaverAdapted = '1';
        el.classList.add('hidden');
    });
}
