document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    if (!sidebar) return;

    const sidebarToggleHeader = document.getElementById('sidebar-toggle-header');
    const sidebarOverlay = document.getElementById('sidebar-overlay');
    const SIDEBAR_STATES = ['expanded', 'compact', 'hidden'];

    const isMobileDevice = () => window.innerWidth < 768;

    const openMobileSidebar = () => {
        sidebar.setAttribute('data-mobile-open', 'true');
        if (sidebarOverlay) {
            sidebarOverlay.setAttribute('data-mobile-overlay', 'true');
        }
        document.body.classList.add('admin-scroll-locked');
    };

    const closeMobileSidebar = () => {
        sidebar.removeAttribute('data-mobile-open');
        if (sidebarOverlay) {
            sidebarOverlay.removeAttribute('data-mobile-overlay');
        }
        document.body.classList.remove('admin-scroll-locked');
    };

    const applySidebarState = (state) => {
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
                closeMobileSidebar();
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
        sidebarOverlay.addEventListener('click', closeMobileSidebar);
    }

    document.addEventListener('click', (e) => {
        const closeMobileBtn = e.target.closest('#sidebar-close-mobile');
        if (closeMobileBtn) {
            closeMobileSidebar();
            return;
        }

        if (isMobileDevice() && sidebar.hasAttribute('data-mobile-open')) {
            const sidebarLink = e.target.closest('#sidebar nav a:not([data-sidebar-dropdown])');
            if (sidebarLink) {
                closeMobileSidebar();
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
                if (submenu) submenu.classList.toggle('hidden');
                if (chevron) chevron.classList.toggle('rotate-180');
            }
        }
    });

    window.addEventListener('resize', () => {
        if (!isMobileDevice() && sidebar.hasAttribute('data-mobile-open')) {
            closeMobileSidebar();
        }
    });

    const savedSidebarState = localStorage.getItem('sidebar_state');
    applySidebarState(savedSidebarState || 'expanded');
});
