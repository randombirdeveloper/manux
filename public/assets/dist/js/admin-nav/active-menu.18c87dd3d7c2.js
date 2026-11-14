(function (root, factory) {
    if (typeof define === 'function' && define.amd) {
        define([], factory);
    } else if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.AdminActiveMenu = factory();
    }
})(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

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

    return {
        syncActiveNavigation
    };
});

