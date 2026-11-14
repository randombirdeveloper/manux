(function (root, factory) {
    if (typeof define === 'function' && define.amd) {
        define([], factory);
    } else if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.AdminSpaNavigation = factory();
    }
})(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    const EXCLUDED_EXTENSIONS = /\.(csv|json|xml|zip|tar|gz|log|sql|bak|txt)(\?.*)?$/i;
    const EXCLUDED_PATHS = /\/(export|download|backup|logout|login)/i;
    let isNavigating = false;
    let dirtyBypassed = false;
    let observer = null;

    function getMetaConfig() {
        const meta = document.querySelector('meta[data-swal-config]');
        return {
            title: meta?.dataset?.swalUnsavedTitle || '',
            text: meta?.dataset?.swalUnsavedText || '',
            leave: meta?.dataset?.swalUnsavedLeave || '',
            stay: meta?.dataset?.swalUnsavedStay || ''
        };
    }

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
        const forms = base.querySelectorAll ? base.querySelectorAll('form') : [];
        for (let k = 0; k < forms.length; k++) {
            const form = forms[k];
            if (form.dataset.dirtyBound === 'true') continue;
            form.dataset.dirtyBound = 'true';
            form.addEventListener('input', function () { updateFormDirtyState(form); });
            form.addEventListener('change', function () { updateFormDirtyState(form); });
            form.addEventListener('submit', function () {
                form.classList.remove('is-form-dirty');
                const bar = form.querySelector('.admin-sticky-save-bar') || document.querySelector('.admin-sticky-save-bar');
                if (bar) bar.classList.remove('is-visible');
            });
        }
    }

    function updateFormDirtyState(form) {
        if (!form) return;
        const dirty = isFormDirty(form);
        form.classList.toggle('is-form-dirty', dirty);
        const bar = form.querySelector('.admin-sticky-save-bar') || document.querySelector('.admin-sticky-save-bar');
        if (bar) {
            bar.classList.toggle('is-visible', dirty);
        }
    }

    function isFormDirty(form) {
        if (!form || form.dataset.ignoreDirty === 'true') return false;
        const elements = form.elements;
        for (let i = 0; i < elements.length; i++) {
            const el = elements[i];
            if (el.disabled || el.dataset.ignoreDirty === 'true') continue;
            const type = (el.type || '').toLowerCase();
            if (type === 'submit' || type === 'button' || type === 'reset' || type === 'hidden') continue;
            if (type === 'checkbox' || type === 'radio') {
                if (el.checked !== el.defaultChecked) return true;
            } else if (el.tagName === 'SELECT') {
                for (let j = 0; j < el.options.length; j++) {
                    if (el.options[j].selected !== el.options[j].defaultSelected) return true;
                }
            } else if (el.value !== el.defaultValue) {
                return true;
            }
        }
        return false;
    }

    function isAnyFormDirty() {
        const forms = document.querySelectorAll('form:not([data-ignore-dirty="true"])');
        for (let i = 0; i < forms.length; i++) {
            if (isFormDirty(forms[i])) return true;
        }
        return false;
    }

    function promptDirty() {
        if (dirtyBypassed || !isAnyFormDirty()) return Promise.resolve(true);
        const cfg = getMetaConfig();
        if (window.Swal && typeof window.Swal.fire === 'function') {
            return window.Swal.fire({
                title: cfg.title,
                text: cfg.text,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: cfg.leave,
                cancelButtonText: cfg.stay,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#475569'
            }).then((res) => !!res.isConfirmed);
        }
        return Promise.resolve(true);
    }

    function syncActiveNavigation(route) {
        const currentRoute = (route || document.getElementById('main-content')?.dataset?.adminRoute || '').replace(/^(admin\.|admin_)/, '');
        const currentPath = window.location.pathname;

        const sidebarLinks = document.querySelectorAll('.sidebar-link, .sidebar-sublink');
        sidebarLinks.forEach(link => {
            link.classList.remove('sidebar-link--active', 'sidebar-link--parent-active', 'sidebar-sublink--active');
            const icon = link.querySelector('.sidebar-link__icon, .sidebar-sublink__icon');
            if (icon) icon.classList.remove('sidebar-link__icon--active', 'sidebar-sublink__icon--active');
        });

        let matched = currentRoute ? document.querySelector(`.sidebar-sublink[data-admin-route="${currentRoute}"], .sidebar-link[data-admin-route="${currentRoute}"]`) : null;
        if (!matched) matched = document.querySelector(`.sidebar-sublink[href="${currentPath}"], .sidebar-link[href="${currentPath}"]`);

        if (matched) {
            if (matched.classList.contains('sidebar-sublink')) {
                matched.classList.add('sidebar-sublink--active');
                const subIcon = matched.querySelector('.sidebar-sublink__icon');
                if (subIcon) subIcon.classList.add('sidebar-sublink__icon--active');
                const subnav = matched.closest('.sidebar-subnav');
                if (subnav) {
                    subnav.classList.remove('hidden');
                    const group = subnav.closest('.sidebar-item-group');
                    const parentBtn = group ? group.querySelector('.sidebar-link--dropdown') : (subnav.id ? document.querySelector(`[data-sidebar-dropdown="${subnav.id}"]`) : null);
                    if (parentBtn) {
                        parentBtn.classList.add('sidebar-link--parent-active');
                        const pIcon = parentBtn.querySelector('.sidebar-link__icon');
                        if (pIcon) pIcon.classList.add('sidebar-link__icon--active');
                        const chevron = parentBtn.querySelector('[data-sidebar-chevron]');
                        if (chevron) chevron.classList.add('rotate-180');
                    }
                }
            } else {
                matched.classList.add('sidebar-link--active');
                const mainIcon = matched.querySelector('.sidebar-link__icon');
                if (mainIcon) mainIcon.classList.add('sidebar-link__icon--active');
            }
        }

        const mybbItems = document.querySelectorAll('.mybb-dropdown-item, [data-mybb-tab-group] > a');
        mybbItems.forEach(item => {
            const itemRoute = (item.dataset?.adminRoute || '').replace(/^(admin\.|admin_)/, '');
            const isActive = currentRoute ? itemRoute === currentRoute : item.getAttribute('href') === currentPath;
            if (item.classList.contains('mybb-dropdown-item')) {
                item.classList.toggle('bg-brand-600', isActive);
                item.classList.toggle('text-white', isActive);
                item.classList.toggle('font-semibold', isActive);
            }
        });

        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        if (sidebar && overlay && !overlay.classList.contains('hidden')) {
            sidebar.classList.remove('open', 'sidebar--open');
            overlay.classList.add('hidden');
            document.body.classList.remove('sidebar-open');
        }

        const mainContent = document.getElementById('main-content');
        if (mainContent) mainContent.focus();
        if (typeof window.scrollTo === 'function') {
            try { window.scrollTo({ top: 0, left: 0, behavior: 'auto' }); } catch {}
        }
    }

    function visit(url) {
        if (!isQualifyingUrl(url)) {
            window.location.href = url;
            return;
        }
        promptDirty().then(allow => {
            if (!allow) return;
            dirtyBypassed = true;
            if (window.htmx && typeof window.htmx.ajax === 'function') {
                window.htmx.ajax('GET', url, {
                    target: '#main-content',
                    select: '#main-content',
                    swap: 'outerHTML transition:true show:window:top',
                    pushUrl: true,
                    sync: '#main-content:replace'
                }).finally(() => { dirtyBypassed = false; });
            } else {
                window.location.href = url;
            }
        });
    }

    function setupLifecycle() {
        document.body.addEventListener('click', function (e) {
            const link = e.target.closest('a');
            if (!link || !isQualifyingLink(link)) return;
            if (!dirtyBypassed && isAnyFormDirty()) {
                e.preventDefault();
                e.stopImmediatePropagation();
                promptDirty().then(allow => {
                    if (allow) {
                        dirtyBypassed = true;
                        if (link.hasAttribute('hx-boost') && window.htmx) {
                            window.htmx.trigger(link, 'click');
                        } else {
                            visit(link.getAttribute('href'));
                        }
                        setTimeout(() => { dirtyBypassed = false; }, 100);
                    }
                });
            }
        }, true);

        document.body.addEventListener('htmx:configRequest', function (e) {
            if (e.detail?.target?.id === 'main-content' || e.detail?.elt?.getAttribute('hx-target') === '#main-content') {
                isNavigating = true;
                document.body.classList.add('is-admin-navigating');
                const main = document.getElementById('main-content');
                if (main) main.setAttribute('aria-busy', 'true');
                const announcer = document.getElementById('admin-spa-announcer');
                if (announcer) announcer.textContent = '...';
            }
        });

        document.body.addEventListener('htmx:beforeSwap', function (e) {
            if (e.detail?.target?.id !== 'main-content') return;
            const xhr = e.detail?.xhr;
            if (xhr && (xhr.status >= 400 || xhr.status === 401 || xhr.status === 403 || xhr.status === 404)) {
                e.detail.shouldSwap = false;
                window.location.href = xhr.responseURL || window.location.href;
                return;
            }
            const resp = xhr ? xhr.responseText : '';
            if (resp && !resp.includes('id="main-content"') && !resp.includes("id='main-content'")) {
                e.detail.shouldSwap = false;
                window.location.href = xhr.responseURL || window.location.href;
                return;
            }
            const prefersReducedMotion = typeof window !== 'undefined' && window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (!prefersReducedMotion && e.detail && e.detail.shouldSwap !== false) {
                const existingSwap = String(e.detail.swapOverride || e.detail.elt?.getAttribute('hx-swap') || 'innerHTML');
                if (!existingSwap.includes('swap:')) {
                    e.detail.swapOverride = existingSwap + ' swap:140ms';
                }
                const main = document.getElementById('main-content');
                if (main) main.classList.add('page-content-leaving');
            }
            document.body.classList.add('is-admin-navigating-settling');
        });

        document.body.addEventListener('htmx:afterSwap', function (e) {
            if (e.detail?.target?.id !== 'main-content') return;
            const target = e.detail.target;
            target.classList.remove('page-content-leaving');
            target.classList.add('page-content-swapping');
            enhanceContainer(target);
            const route = target.dataset?.adminRoute || '';
            syncActiveNavigation(route);
            const mainContent = document.getElementById('main-content');
            if (mainContent) {
                mainContent.setAttribute('tabindex', '-1');
                mainContent.focus();
            }
            const titleEl = target.querySelector('h1, .admin-page-title, [data-admin-title]');
            if (titleEl) {
                const titleText = titleEl.textContent.trim();
                if (titleText) {
                    const parts = document.title.split('|');
                    const suffix = parts.length > 1 ? parts.pop().trim() : '';
                    document.title = suffix ? titleText + ' | ' + suffix : titleText;
                    const announcer = document.getElementById('admin-spa-announcer');
                    if (announcer) announcer.textContent = titleText;
                }
            }
            document.dispatchEvent(new CustomEvent('admin:pageReady', { detail: { target, route } }));
        });

        function endNavigation() {
            isNavigating = false;
            document.body.classList.remove('is-admin-navigating', 'is-admin-navigating-settling');
            const main = document.getElementById('main-content');
            if (main) {
                main.removeAttribute('aria-busy');
                main.classList.remove('page-content-leaving', 'page-content-swapping');
            }
        }

        document.addEventListener('app:pageReady', endNavigation);
        document.body.addEventListener('htmx:responseError', function (e) {
            endNavigation();
            const announcer = document.getElementById('admin-spa-announcer');
            if (announcer) announcer.textContent = '!';
            if (e.detail?.xhr?.responseURL) window.location.href = e.detail.xhr.responseURL;
        });
        document.body.addEventListener('htmx:sendError', endNavigation);
        document.body.addEventListener('htmx:timeout', endNavigation);

        document.body.addEventListener('app:beforePageChange', function (e) {
            const el = e.detail?.rootElement;
            if (!el) return;
            if (el._chart && typeof el._chart.destroy === 'function') {
                el._chart.destroy();
                delete el._chart;
            }
            if (el._sortable && typeof el._sortable.destroy === 'function') {
                el._sortable.destroy();
                delete el._sortable;
            }
        });

        document.body.addEventListener('htmx:beforeCleanupElement', function (e) {
            const el = e.detail?.elt;
            if (!el) return;
            if (el._chart && typeof el._chart.destroy === 'function') {
                el._chart.destroy();
                delete el._chart;
            }
            if (el._sortable && typeof el._sortable.destroy === 'function') {
                el._sortable.destroy();
                delete el._sortable;
            }
        });

        window.addEventListener('beforeunload', function (e) {
            if (!dirtyBypassed && isAnyFormDirty()) {
                e.preventDefault();
                e.returnValue = '';
            }
        });

        if (window.MutationObserver) {
            observer = new MutationObserver(mutations => {
                for (let i = 0; i < mutations.length; i++) {
                    const added = mutations[i].addedNodes;
                    for (let j = 0; j < added.length; j++) {
                        const node = added[j];
                        if (node.nodeType === 1) enhanceContainer(node);
                    }
                }
            });
            const container = document.getElementById('admin-layout-container') || document.body;
            observer.observe(container, { childList: true, subtree: true });
        }
    }

    function init() {
        if (document.body && document.body.dataset.adminSpa === 'off') return;
        enhanceContainer(document);
        setupLifecycle();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    return {
        getAdminBasePath,
        isQualifyingUrl,
        isQualifyingLink,
        enhanceLink,
        enhanceContainer,
        syncActiveNavigation,
        isDirty: isAnyFormDirty,
        promptDirty,
        visit,
        init
    };
});
