const STORAGE_KEY = 'manux_debug_toolbar_open';
let memoryOpenState = false;

export function getStoredOpenState() {
    try {
        if (typeof window !== 'undefined' && window.sessionStorage) {
            return window.sessionStorage.getItem(STORAGE_KEY) === 'true';
        }
    } catch {
    }
    return memoryOpenState;
}

export function setStoredOpenState(isOpen) {
    memoryOpenState = isOpen;
    try {
        if (typeof window !== 'undefined' && window.sessionStorage) {
            window.sessionStorage.setItem(STORAGE_KEY, isOpen ? 'true' : 'false');
        }
    } catch {
    }
}

export function openPanel(triggerBtn, panel) {
    if (!triggerBtn || !panel) {
        return;
    }
    panel.removeAttribute('hidden');
    panel.classList.remove('hidden');
    triggerBtn.setAttribute('aria-expanded', 'true');
    setStoredOpenState(true);
}

export function closePanel(triggerBtn, panel, shouldFocus) {
    if (!triggerBtn || !panel) {
        return;
    }
    panel.setAttribute('hidden', '');
    panel.classList.add('hidden');
    triggerBtn.setAttribute('aria-expanded', 'false');
    setStoredOpenState(false);
    if (shouldFocus && typeof triggerBtn.focus === 'function') {
        triggerBtn.focus();
    }
}

export function updateMobileBarOffset(container) {
    if (!container || typeof document === 'undefined') {
        return;
    }
    const mobileBar = document.querySelector('.mobile-bottom-bar');
    const hasVisibleMobileBar = mobileBar && (mobileBar.offsetWidth > 0 || mobileBar.offsetHeight > 0 || (typeof window !== 'undefined' && window.getComputedStyle && window.getComputedStyle(mobileBar).display !== 'none'));
    if (hasVisibleMobileBar || (document.body && document.body.classList.contains('has-mobile-nav'))) {
        container.classList.add('has-mobile-bottom-bar');
    } else {
        container.classList.remove('has-mobile-bottom-bar');
    }
}

export function updateToolbarMetricsFromData(data) {
    if (!data || data.is_poll || typeof document === 'undefined') {
        return;
    }

    const toolbar = document.getElementById('manux-debug-toolbar');
    if (!toolbar) {
        return;
    }

    const durationEl = toolbar.querySelector('[data-debug-field="duration"]');
    if (durationEl && typeof data.duration !== 'undefined') {
        durationEl.textContent = `${data.duration} ms`;
    }

    const memoryEl = toolbar.querySelector('[data-debug-field="memory"]');
    if (memoryEl && typeof data.peak_memory !== 'undefined') {
        memoryEl.textContent = `${data.peak_memory} MB`;
    }

    const queriesEl = toolbar.querySelector('[data-debug-field="queries"]');
    if (queriesEl && typeof data.query_count !== 'undefined') {
        queriesEl.textContent = `${data.query_count} (${data.query_duration || 0} ms)`;
        if (data.query_count > 0) {
            queriesEl.className = 'debug-toolbar-panel__badge debug-toolbar-panel__badge--info';
        } else {
            queriesEl.className = 'debug-toolbar-panel__badge debug-toolbar-panel__badge--success';
        }
    }

    const triggerBadge = toolbar.querySelector('#debug-toolbar-badge');
    if (triggerBadge && typeof data.query_count !== 'undefined') {
        triggerBadge.textContent = String(data.query_count);
        if (data.query_count > 0) {
            triggerBadge.className = 'debug-toolbar-trigger__badge debug-toolbar-trigger__badge--info';
        } else {
            triggerBadge.className = 'debug-toolbar-trigger__badge debug-toolbar-trigger__badge--success';
        }
    }

    const slowRow = toolbar.querySelector('[data-debug-row="slow"]');
    const slowBadge = toolbar.querySelector('[data-debug-field="slow-queries"]');
    if (slowRow && slowBadge) {
        const slowCount = parseInt(data.slow_query_count, 10) || 0;
        if (slowCount > 0) {
            slowBadge.textContent = String(slowCount);
            slowRow.removeAttribute('hidden');
            slowRow.classList.remove('hidden');
        } else {
            slowRow.setAttribute('hidden', '');
            slowRow.classList.add('hidden');
        }
    }

    const nPlusOneRow = toolbar.querySelector('[data-debug-row="nplusone"]');
    const nPlusOneBadge = toolbar.querySelector('[data-debug-field="nplusone"]');
    if (nPlusOneRow && nPlusOneBadge) {
        const nPlusOneCount = parseInt(data.n_plus_one_count, 10) || 0;
        if (nPlusOneCount > 0) {
            nPlusOneBadge.textContent = String(nPlusOneCount);
            nPlusOneRow.removeAttribute('hidden');
            nPlusOneRow.classList.remove('hidden');
        } else {
            nPlusOneRow.setAttribute('hidden', '');
            nPlusOneRow.classList.add('hidden');
        }
    }

    const routeEl = toolbar.querySelector('[data-debug-field="route"]');
    if (routeEl && data.method && data.path) {
        const routeText = `${data.method} ${data.path}`;
        routeEl.textContent = routeText;
        routeEl.setAttribute('title', routeText);
    }
}

export function handleHtmxResponse(evt) {
    const headers = evt && evt.detail && evt.detail.ctx && evt.detail.ctx.response && evt.detail.ctx.response.headers;
    if (!headers || typeof headers.get !== 'function') {
        return;
    }
    const header = headers.get('X-Debug-Toolbar');
    if (!header) {
        return;
    }
    try {
        const data = JSON.parse(header);
        updateToolbarMetricsFromData(data);
    } catch (error) {
        console.error(error);
    }
}

export function initDebugToolbar() {
    if (typeof document === 'undefined') {
        return;
    }

    const toolbar = document.getElementById('manux-debug-toolbar');
    if (!toolbar) {
        return;
    }

    updateMobileBarOffset(toolbar);

    const triggerBtn = toolbar.querySelector('#debug-toolbar-trigger');
    const panel = toolbar.querySelector('#debug-toolbar-panel');
    const closeBtn = toolbar.querySelector('[data-action="close-debug-toolbar"]');

    toolbar.removeAttribute('hidden');
    toolbar.classList.remove('hidden');

    const shouldBeOpen = getStoredOpenState();
    if (shouldBeOpen) {
        openPanel(triggerBtn, panel);
    } else {
        closePanel(triggerBtn, panel, false);
    }

    if (toolbar.dataset.initialized === 'true') {
        return;
    }
    toolbar.dataset.initialized = 'true';

    if (triggerBtn && panel) {
        triggerBtn.addEventListener('click', function () {
            const isCurrentlyOpen = !panel.hasAttribute('hidden') && !panel.classList.contains('hidden');
            if (isCurrentlyOpen) {
                closePanel(triggerBtn, panel, false);
            } else {
                openPanel(triggerBtn, panel);
            }
        });
    }

    if (closeBtn && triggerBtn && panel) {
        closeBtn.addEventListener('click', function () {
            closePanel(triggerBtn, panel, true);
        });
    }
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDebugToolbar);
    } else {
        initDebugToolbar();
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const toolbar = document.getElementById('manux-debug-toolbar');
            if (!toolbar) {
                return;
            }
            const panel = toolbar.querySelector('#debug-toolbar-panel');
            const triggerBtn = toolbar.querySelector('#debug-toolbar-trigger');
            if (panel && !panel.hasAttribute('hidden') && !panel.classList.contains('hidden')) {
                closePanel(triggerBtn, panel, true);
            }
        }
    });

    document.addEventListener('htmx:after:request', handleHtmxResponse);
    document.addEventListener('htmx:after:swap', function () {
        updateMobileBarOffset(document.getElementById('manux-debug-toolbar'));
    });
}
