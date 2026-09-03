document.addEventListener('DOMContentLoaded', () => {
    const root = document.documentElement;
    const availableAccents = ['crimson', 'emerald', 'indigo', 'amber'];

    const applyThemeAccent = (accent) => {
        const safeAccent = availableAccents.includes(accent) ? accent : 'crimson';
        availableAccents.forEach(value => root.classList.remove(`accent-${value}`));
        root.classList.add(`accent-${safeAccent}`);
        localStorage.setItem('theme_accent', safeAccent);

        document.querySelectorAll('[data-theme-accent]').forEach(btn => {
            const check = btn.querySelector('.check-icon');
            if (btn.dataset.themeAccent === safeAccent) {
                btn.classList.add('ring-2', 'ring-white');
                if (check) check.classList.remove('opacity-0');
            } else {
                btn.classList.remove('ring-2', 'ring-white');
                if (check) check.classList.add('opacity-0');
            }
        });
    };

    const applyThemeMode = (mode) => {
        const safeMode = ['dark', 'light'].includes(mode) ? mode : 'dark';
        root.classList.remove('dark', 'light');
        root.classList.add(safeMode);
        root.setAttribute('data-theme', safeMode);
        localStorage.setItem('theme_mode', safeMode);

        document.querySelectorAll('[data-theme-mode]').forEach(btn => {
            const isActive = btn.dataset.themeMode === safeMode;
            btn.classList.toggle('border-brand-600', isActive);
            btn.classList.toggle('bg-brand-600/10', isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('text-dark-muted', !isActive);
        });
    };

    const applyNavMode = (navMode) => {
        const safeNav = ['sidebar', 'top', 'compact'].includes(navMode) ? navMode : 'sidebar';
        root.setAttribute('data-nav-layout', safeNav);
        localStorage.setItem('nav_layout', safeNav);

        document.querySelectorAll('[data-nav-mode]').forEach(btn => {
            const isActive = btn.dataset.navMode === safeNav;
            btn.classList.toggle('border-brand-600', isActive);
            btn.classList.toggle('bg-brand-600/10', isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('text-dark-muted', !isActive);
        });
    };

    document.addEventListener('click', (e) => {
        const custToggle = e.target.closest('[data-theme-customizer-toggle], #btn-open-theme-customizer');
        if (custToggle) {
            e.preventDefault();
            e.stopPropagation();
            const panel = document.querySelector('[data-theme-customizer-panel], #theme-customizer-drawer');
            const overlay = document.getElementById('theme-customizer-overlay');
            if (panel) {
                panel.classList.toggle('hidden');
                panel.classList.toggle('translate-x-full');
            }
            if (overlay) overlay.classList.toggle('hidden');
            return;
        }

        const custClose = e.target.closest('[data-theme-customizer-close], #btn-close-theme-customizer');
        if (custClose) {
            e.preventDefault();
            e.stopPropagation();
            const panel = document.querySelector('[data-theme-customizer-panel], #theme-customizer-drawer');
            const overlay = document.getElementById('theme-customizer-overlay');
            if (panel) {
                panel.classList.add('hidden', 'translate-x-full');
            }
            if (overlay) overlay.classList.add('hidden');
            return;
        }

        const modeBtn = e.target.closest('[data-theme-mode]');
        if (modeBtn) {
            applyThemeMode(modeBtn.dataset.themeMode);
            return;
        }

        const navModeBtn = e.target.closest('[data-nav-mode]');
        if (navModeBtn) {
            applyNavMode(navModeBtn.dataset.navMode);
            return;
        }

        const accentBtn = e.target.closest('[data-theme-accent]');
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
            const panel = document.querySelector('[data-theme-customizer-panel], #theme-customizer-drawer');
            const overlay = document.getElementById('theme-customizer-overlay');
            if (panel && (!panel.classList.contains('hidden') || !panel.classList.contains('translate-x-full'))) {
                panel.classList.add('hidden', 'translate-x-full');
            }
            if (overlay) overlay.classList.add('hidden');
        }
    });

    window.applyThemeAccent = applyThemeAccent;
    window.applyThemeMode = applyThemeMode;
    window.applyNavMode = applyNavMode;
});
