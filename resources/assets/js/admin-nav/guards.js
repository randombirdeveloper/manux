(function (root, factory) {
    if (typeof define === 'function' && define.amd) {
        define([], factory);
    } else if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.AdminNavGuards = factory();
    }
})(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    const EXCLUDED_EXTENSIONS = /\.(csv|json|xml|zip|tar|gz|log|sql|bak|txt)(\?.*)?$/i;
    const EXCLUDED_PATHS = /\/(export|download|backup|logout|login)/i;

    function getAdminBasePath() {
        const candidates = [
            document.querySelector('meta[name="admin-dashboard-url"]')?.content,
            document.querySelector('meta[name="admin-base-url"]')?.content,
            document.body?.dataset?.adminBase || document.querySelector('[data-admin-base]')?.dataset?.adminBase
        ].filter(Boolean);
        const currentPath = window.location?.pathname || '';
        let firstValid = '';
        for (const raw of candidates) {
            try {
                const pathname = new URL(raw, window.location.origin).pathname.replace(/\/+$/, '');
                if (!firstValid && pathname) firstValid = pathname;
                if (pathname && (currentPath === pathname || currentPath.startsWith(pathname + '/'))) {
                    return pathname;
                }
            } catch {}
        }
        if (firstValid) return firstValid;
        return window.__appConfig?.routes?.admin || ('/' + 'admin');
    }

    function isQualifyingUrl(rawUrl) {
        if (!rawUrl || typeof rawUrl !== 'string') return false;
        const trimmed = rawUrl.trim();
        if (!trimmed || trimmed.startsWith('#') || trimmed.startsWith('javascript:') || trimmed.startsWith('mailto:') || trimmed.startsWith('tel:')) return false;
        try {
            const loc = window.location;
            const url = new URL(trimmed, loc.origin);
            const base = getAdminBasePath();
            if (url.origin !== loc.origin) return false;
            if (base && !url.pathname.startsWith(base + '/') && url.pathname !== base) return false;
            if (url.pathname === loc.pathname && url.search === loc.search && url.hash !== '') return false;
            return !EXCLUDED_EXTENSIONS.test(url.pathname) && !EXCLUDED_PATHS.test(url.pathname);
        } catch {
            return false;
        }
    }

    function isQualifyingLink(link) {
        if (!link || link.tagName !== 'A') return false;
        if (link.hasAttribute('target') && link.getAttribute('target') !== '_self') return false;
        if (link.hasAttribute('download')) return false;
        if (link.hasAttribute('data-no-spa') || link.getAttribute('data-admin-spa') === 'off' || link.hasAttribute('data-no-boost') || link.getAttribute('data-full-navigation') === 'true') return false;
        if (link.dataset.method && link.dataset.method.toUpperCase() !== 'GET') return false;
        return isQualifyingUrl(link.getAttribute('href'));
    }

    function enhanceLink(link) {
        if (!isQualifyingLink(link)) return;
        link.setAttribute('hx-boost', 'true');
        link.setAttribute('hx-target', '#main-content');
        link.setAttribute('hx-select', '#main-content');
        link.setAttribute('hx-swap', 'outerHTML transition:true show:window:top');
        link.setAttribute('hx-push-url', 'true');
        link.setAttribute('hx-sync', '#main-content:replace');
        link.setAttribute('data-admin-spa-boosted', 'true');
        if (window.htmx && typeof window.htmx.process === 'function') window.htmx.process(link);
    }

    function enhanceContainer(root) {
        const base = root || document;
        const links = base.querySelectorAll ? base.querySelectorAll('a:not([data-admin-spa-boosted])') : [];
        for (let i = 0; i < links.length; i++) enhanceLink(links[i]);
        const getForms = base.querySelectorAll ? base.querySelectorAll('form[data-admin-spa-get="true"]:not([data-admin-spa-boosted])') : [];
        for (let j = 0; j < getForms.length; j++) {
            const form = getForms[j];
            form.setAttribute('hx-boost', 'true');
            form.setAttribute('hx-target', '#main-content');
            form.setAttribute('hx-select', '#main-content');
            form.setAttribute('hx-swap', 'outerHTML transition:true show:window:top');
            form.setAttribute('hx-push-url', 'true');
            form.setAttribute('hx-sync', '#main-content:replace');
            form.setAttribute('data-admin-spa-boosted', 'true');
            if (window.htmx && typeof window.htmx.process === 'function') window.htmx.process(form);
        }
    }

    return {
        getAdminBasePath,
        isQualifyingUrl,
        isQualifyingLink,
        enhanceLink,
        enhanceContainer
    };
});

