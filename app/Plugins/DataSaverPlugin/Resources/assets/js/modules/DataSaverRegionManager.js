let mediaRegionSequence = 0;

export function resolveMediaRegion(img) {
    if (!img) return document.body;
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

export function getMediaRegionId(region) {
    if (!region) return 'media-region-0';
    if (!region.dataset.saverRegionId) {
        mediaRegionSequence++;
        region.dataset.saverRegionId = `media-region-${mediaRegionSequence}`;
    }
    return region.dataset.saverRegionId;
}

export function getBlockedImages(regionId = '') {
    return Array.from(document.querySelectorAll('img[data-data-saver-adapted="1"], [data-saver-nonvisual-deferred]')).filter(media => {
        return regionId === '' || media.dataset.saverRegionId === regionId;
    });
}

export function createRegionLoadButton(regionId, loadImagesConcurrently) {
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
        if (typeof loadImagesConcurrently === 'function') {
            loadImagesConcurrently(getBlockedImages(regionId), () => {
                delete regionBar.dataset.loading;
                ensureRegionLoadButtons(regionId, loadImagesConcurrently);
            });
        }
    });
    return regionBar;
}

export function syncBulkBarContent(bulkBar, count) {
    if (!bulkBar) return;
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

export function ensureRegionLoadButtons(changedRegionId = '', loadImagesConcurrently = null) {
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
            regionBar = createRegionLoadButton(regionId, loadImagesConcurrently);
            region.insertBefore(regionBar, region.firstChild);
        }
        syncBulkBarContent(regionBar, images.length);
        if (regionBar.dataset.loading !== '1') regionBar.classList.remove('hidden');
    });
}

export function initMediaRegions(changedRegionId = '', loadImagesConcurrently = null) {
    ensureRegionLoadButtons(changedRegionId, loadImagesConcurrently);
}

export function restoreRegionMedia(regionId = '') {
    const images = getBlockedImages(regionId);
    images.forEach(img => {
        img.removeAttribute('data-data-saver-adapted');
        img.removeAttribute('data-saver-region-id');
    });
}
