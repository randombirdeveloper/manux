document.addEventListener('DOMContentLoaded', () => {
    const root = document.documentElement;
    const availableAccents = ['crimson', 'emerald', 'indigo', 'amber', 'cyan'];
    const themeModeButtons = Array.from(document.querySelectorAll('button[data-theme-mode]'));
    const themeAccentButtons = Array.from(document.querySelectorAll('button[data-theme-accent]'));
    const navModeButtons = Array.from(document.querySelectorAll('button[data-nav-mode]'));
    const panel = document.querySelector('[data-theme-customizer-panel], #theme-customizer-drawer');
    const overlay = document.getElementById('theme-customizer-overlay');
    const bootstrapNavMode = window.applyNavMode;
    const scheduleFrame = window.requestAnimationFrame?.bind(window) || ((callback) => window.setTimeout(callback, 0));
    const cancelFrame = window.cancelAnimationFrame?.bind(window) || window.clearTimeout.bind(window);
    let transitionReleaseFrame = 0;

    const updatePressedState = (buttons, dataKey, activeValue) => {
        buttons.forEach(button => {
            const isActive = button.dataset[dataKey] === activeValue;
            if (button.getAttribute('aria-pressed') !== String(isActive)) {
                button.setAttribute('aria-pressed', String(isActive));
            }
        });
    };

    const releaseThemeTransition = () => {
        if (transitionReleaseFrame) {
            cancelFrame(transitionReleaseFrame);
        }
        transitionReleaseFrame = scheduleFrame(() => {
            transitionReleaseFrame = scheduleFrame(() => {
                root.classList.remove('theme-switching');
                transitionReleaseFrame = 0;
            });
        });
    };

    const applyThemeAccent = (accent) => {
        const safeAccent = availableAccents.includes(accent) ? accent : 'crimson';
        const currentAccent = availableAccents.find(value => root.classList.contains(`accent-${value}`));
        if (currentAccent !== safeAccent) {
            root.classList.add('theme-switching');
            if (currentAccent) {
                root.classList.replace(`accent-${currentAccent}`, `accent-${safeAccent}`);
            } else {
                root.classList.add(`accent-${safeAccent}`);
            }
            releaseThemeTransition();
        }
        if (root.dataset.themeAccent !== safeAccent) {
            root.dataset.themeAccent = safeAccent;
        }
        if (localStorage.getItem('admin_theme_accent') !== safeAccent) {
            localStorage.setItem('admin_theme_accent', safeAccent);
        }
        updatePressedState(themeAccentButtons, 'themeAccent', safeAccent);
    };

    const applyThemeMode = (mode) => {
        const safeMode = ['dark', 'light'].includes(mode) ? mode : 'dark';
        const currentMode = root.classList.contains('light') ? 'light' : (root.classList.contains('dark') ? 'dark' : '');
        if (currentMode !== safeMode) {
            root.classList.add('theme-switching');
            if (currentMode) {
                root.classList.replace(currentMode, safeMode);
            } else {
                root.classList.add(safeMode);
            }
            releaseThemeTransition();
        }
        if (root.dataset.theme !== safeMode) {
            root.dataset.theme = safeMode;
        }
        if (localStorage.getItem('admin_theme_mode') !== safeMode) {
            localStorage.setItem('admin_theme_mode', safeMode);
        }
        updatePressedState(themeModeButtons, 'themeMode', safeMode);
    };

    const applyNavMode = (navMode) => {
        const safeNav = ['sidebar', 'header'].includes(navMode) ? navMode : 'sidebar';
        if (localStorage.getItem('admin_nav_mode') !== safeNav) {
            localStorage.setItem('admin_nav_mode', safeNav);
        }
        bootstrapNavMode?.(safeNav);
        updatePressedState(navModeButtons, 'navMode', safeNav);
    };

    document.addEventListener('click', (e) => {
        const custToggle = e.target.closest('[data-theme-customizer-toggle], #btn-open-theme-customizer');
        if (custToggle) {
            e.preventDefault();
            e.stopPropagation();
            if (panel) {
                panel.classList.toggle('hidden');
                panel.classList.toggle('translate-x-full');
                custToggle.setAttribute('aria-expanded', String(!panel.classList.contains('hidden')));
            }
            if (overlay) overlay.classList.toggle('hidden');
            return;
        }

        const custClose = e.target.closest('[data-theme-customizer-close], #btn-close-theme-customizer');
        if (custClose) {
            e.preventDefault();
            e.stopPropagation();
            if (panel) {
                panel.classList.add('hidden', 'translate-x-full');
            }
            document.querySelector('[data-theme-customizer-toggle]')?.setAttribute('aria-expanded', 'false');
            if (overlay) overlay.classList.add('hidden');
            return;
        }

        const modeBtn = e.target.closest('button[data-theme-mode]');
        if (modeBtn) {
            applyThemeMode(modeBtn.dataset.themeMode);
            return;
        }

        const navModeBtn = e.target.closest('button[data-nav-mode]');
        if (navModeBtn) {
            applyNavMode(navModeBtn.dataset.navMode);
            return;
        }

        const accentBtn = e.target.closest('button[data-theme-accent]');
        if (accentBtn) {
            applyThemeAccent(accentBtn.dataset.themeAccent);
            return;
        }

        const resetBtn = e.target.closest('[data-theme-reset]');
        if (resetBtn) {
            applyThemeMode('dark');
            applyThemeAccent('crimson');
            applyNavMode('sidebar');
            return;
        }

        if (!e.target.closest('[data-theme-customizer-panel], #theme-customizer-drawer') && !e.target.closest('[data-theme-customizer-toggle], #btn-open-theme-customizer')) {
            if (panel && (!panel.classList.contains('hidden') || !panel.classList.contains('translate-x-full'))) {
                panel.classList.add('hidden', 'translate-x-full');
            }
            document.querySelector('[data-theme-customizer-toggle]')?.setAttribute('aria-expanded', 'false');
            if (overlay) overlay.classList.add('hidden');
        }
    });

    updatePressedState(themeModeButtons, 'themeMode', root.classList.contains('light') ? 'light' : 'dark');
    const initialAccent = localStorage.getItem('admin_theme_accent') || localStorage.getItem('theme_accent') || 'crimson';
    if (!root.dataset.themeAccent) {
        root.dataset.themeAccent = initialAccent;
    }
    updatePressedState(themeAccentButtons, 'themeAccent', initialAccent);
    updatePressedState(navModeButtons, 'navMode', localStorage.getItem('admin_nav_mode') || 'sidebar');

    window.applyThemeAccent = applyThemeAccent;
    window.applyThemeMode = applyThemeMode;
});
