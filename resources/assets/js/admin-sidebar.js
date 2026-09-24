document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    if (!sidebar) return;

    const sidebarToggleHeader = document.getElementById('sidebar-toggle-header');
    const sidebarOverlay = document.getElementById('sidebar-overlay');
    const SIDEBAR_STATES = ['expanded', 'compact', 'hidden'];

    const isMobileDevice = () => window.innerWidth < 768;

    const getFocusableElements = () => {
        return Array.from(sidebar.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])'))
            .filter(el => !el.closest('.hidden') && el.offsetParent !== null);
    };

    const openMobileSidebar = () => {
        sidebar.setAttribute('data-mobile-open', 'true');
        sidebar.setAttribute('aria-hidden', 'false');
        if (sidebarToggleHeader) {
            sidebarToggleHeader.setAttribute('aria-expanded', 'true');
        }
        if (sidebarOverlay) {
            sidebarOverlay.setAttribute('data-mobile-overlay', 'true');
        }
        document.body.classList.add('admin-scroll-locked');

        const closeBtn = document.getElementById('sidebar-close-mobile');
        if (closeBtn) {
            closeBtn.focus();
        } else {
            const firstFocusable = getFocusableElements()[0];
            if (firstFocusable) firstFocusable.focus();
        }
    };

    const closeMobileSidebar = (restoreFocus = false) => {
        sidebar.removeAttribute('data-mobile-open');
        if (isMobileDevice()) {
            sidebar.setAttribute('aria-hidden', 'true');
        } else {
            sidebar.removeAttribute('aria-hidden');
        }
        if (sidebarToggleHeader) {
            sidebarToggleHeader.setAttribute('aria-expanded', 'false');
            if (restoreFocus) {
                sidebarToggleHeader.focus();
            }
        }
        if (sidebarOverlay) {
            sidebarOverlay.removeAttribute('data-mobile-overlay');
        }
        document.body.classList.remove('admin-scroll-locked');
    };

    const applySidebarState = (state) => {
        if (isMobileDevice()) {
            sidebar.removeAttribute('data-sidebar-state');
            return;
        }
        sidebar.setAttribute('data-sidebar-state', state);
        localStorage.setItem('sidebar_state', state);
    };

    const cycleSidebarState = (e) => {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        if (isMobileDevice()) {
            if (sidebar.hasAttribute('data-mobile-open')) {
                closeMobileSidebar(true);
            } else {
                openMobileSidebar();
            }
        } else {
            const current = sidebar.getAttribute('data-sidebar-state') || 'expanded';
            const idx = SIDEBAR_STATES.indexOf(current);
            const next = SIDEBAR_STATES[(idx + 1) % SIDEBAR_STATES.length];
            applySidebarState(next);
        }
    };

    if (sidebarToggleHeader) {
        sidebarToggleHeader.addEventListener('click', cycleSidebarState);
    }

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', () => closeMobileSidebar(true));
    }

    document.addEventListener('click', (e) => {
        const closeMobileBtn = e.target.closest('#sidebar-close-mobile');
        if (closeMobileBtn) {
            closeMobileSidebar(true);
            return;
        }

        if (isMobileDevice() && sidebar.hasAttribute('data-mobile-open')) {
            const sidebarLink = e.target.closest('#sidebar nav a:not([data-sidebar-dropdown])');
            if (sidebarLink) {
                closeMobileSidebar(false);
            }
        }

        const sidebarBtn = e.target.closest('[data-sidebar-dropdown]');
        if (sidebarBtn) {
            e.preventDefault();
            e.stopPropagation();
            const targetId = sidebarBtn.getAttribute('data-sidebar-dropdown');
            if (targetId) {
                const submenu = document.getElementById(targetId);
                const chevron = sidebarBtn.querySelector('[data-sidebar-chevron]');
                if (submenu) {
                    const isSubHidden = submenu.classList.toggle('hidden');
                    sidebarBtn.setAttribute('aria-expanded', isSubHidden ? 'false' : 'true');
                }
                if (chevron) chevron.classList.toggle('rotate-180');
            }
        }
    });

    document.addEventListener('keydown', (e) => {
        if (!isMobileDevice() || !sidebar.hasAttribute('data-mobile-open')) return;

        if (e.key === 'Escape') {
            e.preventDefault();
            closeMobileSidebar(true);
            return;
        }

        if (e.key === 'Tab') {
            const focusables = getFocusableElements();
            if (focusables.length === 0) return;

            const first = focusables[0];
            const last = focusables[focusables.length - 1];

            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
    });

    let lastIsMobile = isMobileDevice();
    window.addEventListener('resize', () => {
        const currentIsMobile = isMobileDevice();
        if (currentIsMobile !== lastIsMobile) {
            lastIsMobile = currentIsMobile;
            if (currentIsMobile) {
                closeMobileSidebar(false);
            } else {
                sidebar.removeAttribute('data-mobile-open');
                sidebar.removeAttribute('aria-hidden');
                document.body.classList.remove('admin-scroll-locked');
                const saved = localStorage.getItem('sidebar_state') || 'expanded';
                applySidebarState(saved);
            }
        }
    });

    if (isMobileDevice()) {
        closeMobileSidebar(false);
    } else {
        const savedSidebarState = localStorage.getItem('sidebar_state') || 'expanded';
        applySidebarState(savedSidebarState);
    }
});
