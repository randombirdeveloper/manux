export function getStoredBlogViewMode() {
    try {
        const saved = window.localStorage.getItem('blog_layout_mode');
        if (saved === 'top' || saved === 'sidebar') {
            return saved;
        }
    } catch (e) {}

    try {
        const match = document.cookie.match(/(?:^|;\s*)blog_layout_mode=([^;]+)/);
        if (match && (match[1] === 'top' || match[1] === 'sidebar')) {
            return match[1];
        }
    } catch (e) {}

    if (typeof document !== 'undefined') {
        const layout = document.querySelector('.blog-layout');
        if (layout) {
            const initialMode = layout.getAttribute('data-layout-mode');
            if (initialMode === 'top' || initialMode === 'sidebar') {
                return initialMode;
            }
        }
    }

    return 'top';
}

export function persistBlogViewMode(mode) {
    try {
        window.localStorage.setItem('blog_layout_mode', mode);
    } catch (e) {}

    try {
        document.cookie = 'blog_layout_mode=' + encodeURIComponent(mode) + '; path=/; max-age=31536000; SameSite=Lax';
    } catch (e) {}
}

export function toggleBlogFilterPanel() {
    const toggleBtn = document.querySelector('#blog-filter-toggle');
    const fieldsPanel = document.querySelector('#blog-filter-fields-panel');
    if (!toggleBtn || !fieldsPanel) {
        return;
    }
    const isExpanded = fieldsPanel.classList.contains('is-expanded');
    if (isExpanded) {
        if (typeof window.closeAllCustomSelects === 'function') {
            window.closeAllCustomSelects(null);
        }
        fieldsPanel.classList.remove('is-expanded');
        fieldsPanel.setAttribute('inert', '');
        toggleBtn.classList.remove('is-active');
        toggleBtn.setAttribute('aria-expanded', 'false');
    } else {
        fieldsPanel.classList.add('is-expanded');
        fieldsPanel.removeAttribute('inert');
        toggleBtn.classList.add('is-active');
        toggleBtn.setAttribute('aria-expanded', 'true');
    }
}

export function applyBlogViewMode(mode, save = true) {
    if (typeof window.closeAllCustomSelects === 'function') {
        window.closeAllCustomSelects(null);
    }

    const layout = document.querySelector('.blog-layout');
    if (!layout) {
        return;
    }

    const targetMode = mode === 'sidebar' ? 'sidebar' : 'top';
    layout.setAttribute('data-layout-mode', targetMode);

    const buttons = document.querySelectorAll('[data-blog-view-mode]');
    buttons.forEach((btn) => {
        const btnMode = btn.getAttribute('data-blog-view-mode');
        const isActive = btnMode === targetMode;
        btn.classList.toggle('is-active', isActive);
        btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
    });

    const topSlot = document.querySelector('#blog-filters-top-slot');
    const sidebarSlot = document.querySelector('#blog-sidebar-slot');
    const bottomSlot = document.querySelector('#blog-widgets-bottom-slot');
    const form = document.querySelector('#blog-filter-form');
    const widgets = document.querySelector('#blog-widgets-container');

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
        persistBlogViewMode(targetMode);
    }
}

export function initBlogFilterToggle(scope = document) {
    const root = scope || document;
    const toggleBtn = root.querySelector('#blog-filter-toggle');
    const fieldsPanel = root.querySelector('#blog-filter-fields-panel');
    if (!toggleBtn || !fieldsPanel) {
        return;
    }
    const hasActive = fieldsPanel.classList.contains('is-expanded');
    toggleBtn.setAttribute('aria-expanded', hasActive ? 'true' : 'false');
    toggleBtn.classList.toggle('is-active', hasActive);
    if (hasActive) {
        fieldsPanel.removeAttribute('inert');
    } else {
        fieldsPanel.setAttribute('inert', '');
    }

    if (toggleBtn.dataset.filterToggleBound === '1') {
        return;
    }
    toggleBtn.dataset.filterToggleBound = '1';

    toggleBtn.addEventListener('click', (e) => {
        e.preventDefault();
        toggleBlogFilterPanel();
    });

    toggleBtn.addEventListener('keydown', (e) => {
        if ((e.key === 'Enter' || e.key === ' ') && !e.isTrusted) {
            e.preventDefault();
            toggleBlogFilterPanel();
        }
    });
}

export function initDynamicStyles(scope = document) {
    const root = scope || document;
    if (typeof window !== 'undefined' && window.CspStyleRegistry) {
        root.querySelectorAll('[data-cat-color]').forEach((el) => {
            const c = el.dataset.catColor;
            if (c) {
                if (el.classList.contains('blog-badge') || el.classList.contains('blog-card__category')) {
                    window.CspStyleRegistry.apply(el, { 'background-color': c + '20', 'color': c });
                } else {
                    window.CspStyleRegistry.apply(el, { 'background-color': c });
                }
            }
        });
        root.querySelectorAll('[data-bg-color]').forEach((el) => {
            if (el.dataset.bgColor) {
                window.CspStyleRegistry.apply(el, { 'background-color': el.dataset.bgColor });
            }
        });
        return;
    }
    root.querySelectorAll('[data-tag-color]').forEach((el) => {
        el.style.setProperty('--tag-color', el.dataset.tagColor);
    });
    root.querySelectorAll('[data-cat-color]').forEach((el) => {
        const c = el.dataset.catColor;
        el.style.setProperty('--cat-color', c);
        if (el.classList.contains('blog-badge') || el.classList.contains('blog-card__category')) {
            el.style.backgroundColor = c + '20';
            el.style.color = c;
        } else {
            el.style.backgroundColor = c;
        }
    });
    root.querySelectorAll('[data-bg-color]').forEach((el) => {
        el.style.backgroundColor = el.dataset.bgColor;
    });
    root.querySelectorAll('[data-bg-image]').forEach((el) => {
        if (el.dataset.bgImage) {
            el.style.backgroundImage = `url("${el.dataset.bgImage}")`;
        }
    });
}

export function initBlogViewMode(scope = document) {
    const root = scope || document;
    initDynamicStyles(root);
    initBlogFilterToggle(root);
    const mode = getStoredBlogViewMode();
    applyBlogViewMode(mode, false);

    const buttons = root.querySelectorAll('[data-blog-view-mode]');
    buttons.forEach((btn) => {
        if (btn.dataset.blogViewBound === '1') {
            return;
        }
        btn.dataset.blogViewBound = '1';

        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const targetMode = btn.getAttribute('data-blog-view-mode');
            applyBlogViewMode(targetMode, true);
        });

        btn.addEventListener('keydown', (e) => {
            if ((e.key === 'Enter' || e.key === ' ') && !e.isTrusted) {
                e.preventDefault();
                const targetMode = btn.getAttribute('data-blog-view-mode');
                applyBlogViewMode(targetMode, true);
            }
        });
    });
}

export function bindBlogGlobalListeners() {
    if (typeof document === 'undefined') {
        return;
    }
    if (window.__blogViewGlobalBound) {
        return;
    }
    window.__blogViewGlobalBound = true;

    document.addEventListener('submit', (e) => {
        const form = e.target.closest('#blog-filter-form');
        if (!form) return;
        const fromInput = form.querySelector('#filter-date-from, input[name="date_from"]');
        const toInput = form.querySelector('#filter-date-to, input[name="date_to"]');
        if (fromInput && toInput && fromInput.value && toInput.value && fromInput.value > toInput.value) {
            e.preventDefault();
            const msg = form.dataset.errorInvalidDateRange || '';
            if (typeof window !== 'undefined' && window.Swal) {
                window.Swal.fire({
                    icon: 'warning',
                    text: msg,
                });
            }
        }
    });
}

bindBlogGlobalListeners();

if (typeof window !== 'undefined') {
    window.initBlogViewMode = initBlogViewMode;
    window.initBlogFilterToggle = initBlogFilterToggle;
    window.applyBlogViewMode = applyBlogViewMode;
    window.toggleBlogFilterPanel = toggleBlogFilterPanel;
    window.initDynamicStyles = initDynamicStyles;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            initBlogViewMode();
        });
    } else {
        initBlogViewMode();
    }

    document.addEventListener('app:pageReady', () => {
        initBlogViewMode();
    });

    document.addEventListener('htmx:after:swap', () => {
        initBlogViewMode();
    });

    document.addEventListener('app:historyRestored', () => {
        initBlogViewMode();
    });
}
