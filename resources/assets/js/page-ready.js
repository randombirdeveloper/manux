(() => {
    const applyEarlyDomStates = (root = document) => {
        try {
            const catMode = document.documentElement.dataset.categoryViewMode;
            if (catMode === 'single' || catMode === 'double') {
                const isSingle = catMode === 'single';
                root.querySelectorAll?.('.category-showcase, .category-section, .category-groups').forEach((el) => {
                    el.dataset.categoryLayout = catMode;
                });
                root.querySelectorAll?.('.category-grid').forEach((grid) => {
                    grid.dataset.categoryLayout = catMode;
                    grid.classList.toggle('category-grid--cols-1', isSingle);
                    grid.classList.toggle('category-grid--list', isSingle);
                    grid.classList.toggle('category-grid--cols-2', !isSingle);
                });
                root.querySelectorAll?.('.view-mode-switcher [data-category-view]').forEach((btn) => {
                    const bSingle = btn.dataset.categoryView === 'single' || btn.dataset.categoryView === 'list';
                    const active = isSingle === bSingle;
                    btn.classList.toggle('view-mode-btn--active', active);
                    btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
            }
            const threadsMode = document.documentElement.dataset.threadsViewMode;
            if (threadsMode === 'single' || threadsMode === 'double') {
                const isDouble = threadsMode === 'double';
                root.querySelectorAll?.('[data-threads-list]').forEach((list) => {
                    list.classList.toggle('threads-panel--double', isDouble);
                    list.classList.toggle('threads-panel--single', !isDouble);
                });
                root.querySelectorAll?.('.threads-view-mode-switcher [data-threads-view]').forEach((btn) => {
                    const active = (btn.getAttribute('data-threads-view') === 'double') === isDouble;
                    btn.classList.toggle('view-mode-btn--active', active);
                    btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
            }
            root.querySelectorAll?.('[data-collapse-storage]').forEach((btn) => {
                const key = btn.getAttribute('data-collapse-storage');
                if (!key) return;
                const isCollapsed = window.localStorage.getItem(key) === 'collapsed';
                const targetSel = btn.getAttribute('data-collapse-target') || ('#' + (btn.getAttribute('aria-controls') || ''));
                const target = targetSel && targetSel !== '#' ? document.querySelector(targetSel) : null;
                if (!target) return;
                target.hidden = isCollapsed;
                target.classList.toggle('hidden', isCollapsed);
                btn.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
                const card = btn.closest('.forum-card, .panel, .category-group, .category-showcase__section, [data-overview-root]');
                if (card) {
                    card.classList.toggle('panel--collapsed', isCollapsed);
                    if (card.hasAttribute('data-overview-root')) card.classList.toggle('overview-shell--collapsed', isCollapsed);
                    if (card.classList.contains('category-group')) card.classList.toggle('category-group--collapsed', isCollapsed);
                }
            });
            root.querySelectorAll?.('.sidebar-widget[data-widget-id]').forEach((widget) => {
                const id = widget.getAttribute('data-widget-id');
                if (!id) return;
                const isCollapsed = window.localStorage.getItem('sidebar_widget_' + id) === 'collapsed';
                widget.classList.toggle('is-collapsed', isCollapsed);
                widget.classList.toggle('sidebar-widget--collapsed', isCollapsed);
            });
        } catch {}
    };

    const restoreViewModes = () => {
        try {
            const rawCategoryMode = window.localStorage.getItem('category_view_mode');
            const categoryViewMode = rawCategoryMode === 'list' ? 'single' : (rawCategoryMode === 'grid' ? 'double' : rawCategoryMode);
            if (categoryViewMode === 'single' || categoryViewMode === 'double') {
                document.documentElement.dataset.categoryViewMode = categoryViewMode;
                document.cookie = `category_view_mode=${categoryViewMode}; path=/; max-age=31536000; SameSite=Lax`;
            }
            const threadsViewMode = window.localStorage.getItem('threads_view_mode');
            if (threadsViewMode === 'single' || threadsViewMode === 'double') {
                document.documentElement.dataset.threadsViewMode = threadsViewMode;
                document.cookie = `threads_view_mode=${threadsViewMode}; path=/; max-age=31536000; SameSite=Lax`;
            }
        } catch {
            document.documentElement.removeAttribute('data-category-view-mode');
            document.documentElement.removeAttribute('data-threads-view-mode');
        }
        applyEarlyDomStates(document);
    };

    restoreViewModes();
    if (document.readyState === 'loading' && typeof MutationObserver !== 'undefined') {
        const obs = new MutationObserver(() => applyEarlyDomStates(document));
        obs.observe(document.documentElement, { childList: true, subtree: true });
        document.addEventListener('DOMContentLoaded', () => {
            obs.disconnect();
            applyEarlyDomStates(document);
        }, { once: true });
    }
    window.addEventListener('pageshow', restoreViewModes);
    window.addEventListener('popstate', restoreViewModes);
    document.addEventListener('htmx:after:swap', restoreViewModes);
    document.addEventListener('app:historyRestored', restoreViewModes);

    const reveal = () => {
        document.documentElement.dataset.pageState = 'ready';
        document.documentElement.removeAttribute('hidden');
        if (document.body) {
            document.body.removeAttribute('hidden');
        }
        const loader = document.getElementById('spa-center-loader');
        if (loader) {
            loader.classList.remove('is-visible', 'is-initial');
            loader.setAttribute('aria-hidden', 'true');
        }
    };

    reveal();

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', reveal, { once: true });
    }
})();
