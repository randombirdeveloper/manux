(function (root, factory) {
    if (typeof define === 'function' && define.amd) {
        define(['./admin-nav/dirty-forms', './admin-nav/active-menu', './admin-nav/guards'], factory);
    } else if (typeof module === 'object' && module.exports) {
        const dirtyForms = require('./admin-nav/dirty-forms.js');
        const activeMenu = require('./admin-nav/active-menu.js');
        const guards = require('./admin-nav/guards.js');
        module.exports = factory(dirtyForms, activeMenu, guards);
    } else {
        root.AdminSpaNavigation = factory(root.AdminDirtyForms, root.AdminActiveMenu, root.AdminNavGuards);
    }
})(typeof self !== 'undefined' ? self : this, function (dirtyFormsModule, activeMenuModule, guardsModule) {
    'use strict';

    const dirtyForms = dirtyFormsModule || (typeof self !== 'undefined' && self.AdminDirtyForms) || {};
    const activeMenu = activeMenuModule || (typeof self !== 'undefined' && self.AdminActiveMenu) || {};
    const guards = guardsModule || (typeof self !== 'undefined' && self.AdminNavGuards) || {};

    let isNavigating = false;
    let observer = null;

    function enhanceContainer(root) {
        if (guards.enhanceContainer) guards.enhanceContainer(root);
        if (dirtyForms.bindDirtyForms) dirtyForms.bindDirtyForms(root);
    }

    function visit(url) {
        if (!guards.isQualifyingUrl || !guards.isQualifyingUrl(url)) {
            window.location.href = url;
            return;
        }
        (dirtyForms.promptDirty ? dirtyForms.promptDirty() : Promise.resolve(true)).then(allow => {
            if (!allow) return;
            if (dirtyForms.setBypassed) dirtyForms.setBypassed(true);
            if (window.htmx && typeof window.htmx.ajax === 'function') {
                window.htmx.ajax('GET', url, {
                    target: '#main-content',
                    select: '#main-content',
                    swap: 'outerHTML transition:true show:window:top',
                    push: true
                }).finally(() => {
                    if (dirtyForms.setBypassed) dirtyForms.setBypassed(false);
                });
            } else {
                window.location.href = url;
            }
        });
    }

    function setupLifecycle() {
        document.body.addEventListener('click', function (e) {
            const link = e.target.closest('a');
            if (!link || !guards.isQualifyingLink || !guards.isQualifyingLink(link)) return;
            const isBypassed = dirtyForms.isBypassed ? dirtyForms.isBypassed() : false;
            const isDirty = dirtyForms.isAnyFormDirty ? dirtyForms.isAnyFormDirty() : false;
            if (!isBypassed && isDirty) {
                e.preventDefault();
                e.stopImmediatePropagation();
                (dirtyForms.promptDirty ? dirtyForms.promptDirty() : Promise.resolve(true)).then(allow => {
                    if (allow) {
                        if (dirtyForms.setBypassed) dirtyForms.setBypassed(true);
                        if (link.hasAttribute('hx-boost') && window.htmx) {
                            window.htmx.trigger(link, 'click');
                        } else {
                            visit(link.getAttribute('href'));
                        }
                        setTimeout(() => {
                            if (dirtyForms.setBypassed) dirtyForms.setBypassed(false);
                        }, 100);
                    }
                });
            }
        }, true);

        document.body.addEventListener('htmx:config:request', function (e) {
            const ctx = e.detail?.ctx;
            if (ctx?.target?.id === 'main-content' || ctx?.sourceElement?.getAttribute('hx-target') === '#main-content') {
                isNavigating = true;
                document.body.classList.add('is-admin-navigating');
                const main = document.getElementById('main-content');
                if (main) main.setAttribute('aria-busy', 'true');
                const announcer = document.getElementById('admin-spa-announcer');
                if (announcer) announcer.textContent = '...';
            }
        });

        document.body.addEventListener('htmx:before:swap', function (e) {
            const ctx = e.detail?.ctx;
            if (ctx?.target?.id !== 'main-content') return;
            const responseUrl = ctx.response?.raw?.url || window.location.href;
            if (ctx.response && ctx.response.status >= 400) {
                e.preventDefault();
                window.location.href = responseUrl;
                return;
            }
            const resp = ctx.text || '';
            if (resp && !resp.includes('id="main-content"') && !resp.includes("id='main-content'")) {
                e.preventDefault();
                window.location.href = responseUrl;
                return;
            }
            document.body.classList.add('is-admin-navigating-settling');
        });

        document.body.addEventListener('htmx:after:swap', function (e) {
            const target = e.detail?.ctx?.target;
            if (target?.id !== 'main-content') return;
            target.classList.remove('page-content-leaving');
            target.classList.add('page-content-swapping');
            enhanceContainer(target);
            const route = target.dataset?.adminRoute || '';
            if (activeMenu.syncActiveNavigation) activeMenu.syncActiveNavigation(route);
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
        document.body.addEventListener('htmx:response:error', function (e) {
            endNavigation();
            const announcer = document.getElementById('admin-spa-announcer');
            if (announcer) announcer.textContent = '!';
            const responseUrl = e.detail?.ctx?.response?.raw?.url;
            if (responseUrl) window.location.href = responseUrl;
        });
        document.body.addEventListener('htmx:error', endNavigation);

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

        document.body.addEventListener('htmx:before:cleanup', function (e) {
            const el = e.target;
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
            const isBypassed = dirtyForms.isBypassed ? dirtyForms.isBypassed() : false;
            const isDirty = dirtyForms.isAnyFormDirty ? dirtyForms.isAnyFormDirty() : false;
            if (!isBypassed && isDirty) {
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
        getAdminBasePath: guards.getAdminBasePath,
        isQualifyingUrl: guards.isQualifyingUrl,
        isQualifyingLink: guards.isQualifyingLink,
        enhanceLink: guards.enhanceLink,
        enhanceContainer,
        syncActiveNavigation: activeMenu.syncActiveNavigation,
        isDirty: dirtyForms.isAnyFormDirty,
        promptDirty: dirtyForms.promptDirty,
        visit,
        init
    };
});
