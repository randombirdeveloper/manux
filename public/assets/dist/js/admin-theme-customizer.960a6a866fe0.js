document.addEventListener('DOMContentLoaded', () => {
    const root = document.documentElement;
    const availableAccents = ['crimson', 'emerald', 'indigo', 'amber', 'cyan'];
    const themeModeButtons = Array.from(document.querySelectorAll('button[data-theme-mode]'));
    const themeAccentButtons = Array.from(document.querySelectorAll('button[data-theme-accent]'));
    const navModeButtons = Array.from(document.querySelectorAll('button[data-nav-mode]'));
    const panel = document.querySelector('[data-theme-customizer-panel], #theme-customizer-drawer');
    const overlay = document.getElementById('theme-customizer-overlay');
    const bootstrapNavMode = window.applyNavMode;

    const setPanelOpen = (isOpen) => {
        if (!panel) return;
        panel.hidden = !isOpen;
        panel.classList.toggle('hidden', !isOpen);
        panel.classList.toggle('is-open', isOpen);
    };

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

    const applyThemeAccent = (accent, isPersist = true) => {
        const safeAccent = availableAccents.includes(accent) ? accent : 'crimson';

        root.classList.add('theme-switching');
        availableAccents.forEach(val => root.classList.remove(`accent-${val}`));
        root.classList.add(`accent-${safeAccent}`);
        root.dataset.themeAccent = safeAccent;

        if (isPersist) {
            localStorage.setItem('admin_theme_accent', safeAccent);
        }
        releaseThemeTransition();
        updatePressedState(themeAccentButtons, 'themeAccent', safeAccent);
    };

    const applyThemeMode = (mode, isPersist = true) => {
        const safeMode = ['dark', 'light'].includes(mode) ? mode : 'dark';
        const currentMode = root.classList.contains('light') ? 'light' : 'dark';

        if (currentMode !== safeMode) {
            root.classList.add('theme-switching');
            root.classList.toggle('light', safeMode === 'light');
            root.classList.toggle('dark', safeMode !== 'light');
            releaseThemeTransition();
        }

        root.dataset.theme = safeMode;
        if (isPersist) {
            localStorage.setItem('admin_theme_mode', safeMode);
        }

        updatePressedState(themeModeButtons, 'themeMode', safeMode);
    };

    const applyNavMode = (navMode, isPersist = true) => {
        const safeNav = ['sidebar', 'header'].includes(navMode) ? navMode : 'sidebar';
        if (isPersist) {
            localStorage.setItem('admin_nav_mode', safeNav);
        }
        bootstrapNavMode?.(safeNav);
        updatePressedState(navModeButtons, 'navMode', safeNav);
    };

    const resetToDefaults = () => {
        const defaultMode = root.dataset.defaultMode || 'dark';
        const defaultAccent = root.dataset.defaultAccent || 'crimson';
        const defaultNav = root.dataset.defaultNav || 'sidebar';

        applyThemeMode(defaultMode, true);
        applyThemeAccent(defaultAccent, true);
        applyNavMode(defaultNav, true);
    };

    document.addEventListener('click', (e) => {
        const custToggle = e.target.closest('[data-theme-customizer-toggle], #btn-open-theme-customizer');
        if (custToggle) {
            e.preventDefault();
            e.stopPropagation();
            if (panel) {
                const isOpen = panel.hidden || panel.classList.contains('hidden');
                setPanelOpen(isOpen);
                document.querySelectorAll('[data-theme-customizer-toggle]').forEach(toggle => toggle.setAttribute('aria-expanded', String(isOpen)));
            }
            if (overlay) overlay.classList.toggle('hidden');
            return;
        }

        const custClose = e.target.closest('[data-theme-customizer-close], #btn-close-theme-customizer');
        if (custClose) {
            e.preventDefault();
            e.stopPropagation();
            if (panel) {
                setPanelOpen(false);
            }
            document.querySelectorAll('[data-theme-customizer-toggle]').forEach(toggle => toggle.setAttribute('aria-expanded', 'false'));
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
            resetToDefaults();
            return;
        }

        if (!e.target.closest('[data-theme-customizer-panel], #theme-customizer-drawer') && !e.target.closest('[data-theme-customizer-toggle], #btn-open-theme-customizer')) {
            if (panel && (!panel.hidden || !panel.classList.contains('hidden'))) {
                setPanelOpen(false);
            }
            document.querySelectorAll('[data-theme-customizer-toggle]').forEach(toggle => toggle.setAttribute('aria-expanded', 'false'));
            if (overlay) overlay.classList.add('hidden');
        }
    });

    const initialMode = localStorage.getItem('admin_theme_mode') || root.dataset.defaultMode || (root.classList.contains('light') ? 'light' : 'dark');
    const initialAccent = localStorage.getItem('admin_theme_accent') || root.dataset.defaultAccent || root.dataset.themeAccent || 'crimson';
    const initialNav = localStorage.getItem('admin_nav_mode') || root.dataset.defaultNav || 'sidebar';

    updatePressedState(themeModeButtons, 'themeMode', initialMode);
    updatePressedState(themeAccentButtons, 'themeAccent', initialAccent);
    updatePressedState(navModeButtons, 'navMode', initialNav);

    window.applyThemeAccent = applyThemeAccent;
    window.applyThemeMode = applyThemeMode;
    window.adminThemeReset = resetToDefaults;
});
