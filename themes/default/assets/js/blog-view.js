export function initBlogFilterToggle(scope = document) {
    const toggleBtn = scope.querySelector('#blog-filter-toggle') || document.querySelector('#blog-filter-toggle');
    const fieldsPanel = scope.querySelector('#blog-filter-fields-panel') || document.querySelector('#blog-filter-fields-panel');

    if (!toggleBtn || !fieldsPanel) {
        return;
    }

    if (toggleBtn.getAttribute('data-filter-toggle-bound') === '1') {
        return;
    }
    toggleBtn.setAttribute('data-filter-toggle-bound', '1');

    function togglePanel() {
        const isExpanded = fieldsPanel.classList.contains('is-expanded');
        if (isExpanded) {
            fieldsPanel.classList.remove('is-expanded');
            toggleBtn.classList.remove('is-active');
            toggleBtn.setAttribute('aria-expanded', 'false');
        } else {
            fieldsPanel.classList.add('is-expanded');
            toggleBtn.classList.add('is-active');
            toggleBtn.setAttribute('aria-expanded', 'true');
        }
    }

    toggleBtn.addEventListener('click', (e) => {
        e.preventDefault();
        togglePanel();
    });

    toggleBtn.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            togglePanel();
        }
    });
}

export function initBlogViewMode(scope = document) {
    initBlogFilterToggle(scope);

    const layout = scope.querySelector('.blog-layout');
    const toggleContainer = scope.querySelector('.blog-view-toggle');
    if (!layout || !toggleContainer) {
        return;
    }

    if (toggleContainer.getAttribute('data-blog-view-bound') === '1') {
        return;
    }
    toggleContainer.setAttribute('data-blog-view-bound', '1');

    const topSlot = scope.querySelector('#blog-filters-top-slot') || document.querySelector('#blog-filters-top-slot');
    const sidebarSlot = scope.querySelector('#blog-sidebar-slot') || document.querySelector('#blog-sidebar-slot');
    const bottomSlot = scope.querySelector('#blog-widgets-bottom-slot') || document.querySelector('#blog-widgets-bottom-slot');
    const form = scope.querySelector('#blog-filter-form') || document.querySelector('#blog-filter-form');
    const widgets = scope.querySelector('#blog-widgets-container') || document.querySelector('#blog-widgets-container');
    const buttons = toggleContainer.querySelectorAll('[data-blog-view-mode]');

    function getStoredMode() {
        try {
            const saved = window.localStorage.getItem('blog_layout_mode');
            if (saved === 'top' || saved === 'sidebar') {
                return saved;
            }
        } catch (e) {
            return 'top';
        }
        return 'top';
    }

    function persistMode(mode) {
        try {
            window.localStorage.setItem('blog_layout_mode', mode);
        } catch (e) {}

        try {
            document.cookie = 'blog_layout_mode=' + encodeURIComponent(mode) + '; path=/; max-age=31536000; SameSite=Lax';
        } catch (e) {}
    }

    function applyMode(mode, save = true) {
        const targetMode = mode === 'sidebar' ? 'sidebar' : 'top';
        layout.setAttribute('data-layout-mode', targetMode);

        buttons.forEach((btn) => {
            const btnMode = btn.getAttribute('data-blog-view-mode');
            const isActive = btnMode === targetMode;
            btn.classList.toggle('is-active', isActive);
            btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });

        if (form && topSlot && sidebarSlot) {
            if (targetMode === 'top') {
                if (form.parentNode !== topSlot) {
                    topSlot.appendChild(form);
                }
            } else {
                if (form.parentNode !== sidebarSlot) {
                    sidebarSlot.insertBefore(form, sidebarSlot.firstChild);
                }
            }
        }

        if (widgets && bottomSlot && sidebarSlot) {
            if (targetMode === 'top') {
                if (widgets.parentNode !== bottomSlot) {
                    bottomSlot.appendChild(widgets);
                }
            } else {
                if (widgets.parentNode !== sidebarSlot) {
                    sidebarSlot.appendChild(widgets);
                }
            }
        }

        if (save) {
            persistMode(targetMode);
        }
    }

    buttons.forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const mode = btn.getAttribute('data-blog-view-mode');
            applyMode(mode, true);
        });

        btn.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                const mode = btn.getAttribute('data-blog-view-mode');
                applyMode(mode, true);
            }
        });
    });

    const initialMode = getStoredMode();
    applyMode(initialMode, false);
}

if (typeof window !== 'undefined') {
    window.initBlogViewMode = initBlogViewMode;
    window.initBlogFilterToggle = initBlogFilterToggle;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            initBlogViewMode(document);
            initBlogFilterToggle(document);
        });
    } else {
        initBlogViewMode(document);
        initBlogFilterToggle(document);
    }

    document.addEventListener('htmx:afterSwap', (e) => {
        const target = e.detail && e.detail.target ? e.detail.target : document;
        initBlogViewMode(target);
        initBlogFilterToggle(target);
    });

    document.addEventListener('htmx:historyRestore', () => {
        initBlogViewMode(document);
        initBlogFilterToggle(document);
    });
}
