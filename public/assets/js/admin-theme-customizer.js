document.addEventListener('DOMContentLoaded', () => {
    const root = document.documentElement;
    const availableAccents = ['crimson', 'emerald', 'indigo', 'amber', 'cyan'];
    const availableModes = ['midnight', 'dark', 'light', 'ocean'];
    const availableFonts = ['modern', 'jakarta', 'editorial'];

    const themeModeButtons = Array.from(document.querySelectorAll('button[data-theme-mode]'));
    const themeAccentButtons = Array.from(document.querySelectorAll('button[data-theme-accent]'));
    const navModeButtons = Array.from(document.querySelectorAll('button[data-nav-mode]'));
    const fontPresetButtons = Array.from(document.querySelectorAll('button[data-font-preset]'));
    const panel = document.querySelector('[data-theme-customizer-panel], #theme-customizer-drawer');
    const overlay = document.getElementById('theme-customizer-overlay');
    const bootstrapNavMode = window.applyNavMode;

    function getCookie(name) {
        try {
            if (typeof document === 'undefined' || !document.cookie) return null;
            const match = document.cookie.match(new RegExp('(?:^|;\\s*)' + name.replace(/[-[\]{}()*+?.,\\^$|#\s]/g, '\\$&') + '=([^;]*)'));
            return match ? decodeURIComponent(match[1]) : null;
        } catch {
            return null;
        }
    }

    function setCookie(name, value, days = 365) {
        try {
            if (typeof document === 'undefined') return;
            const secure = typeof window !== 'undefined' && window.location && window.location.protocol === 'https:' ? '; Secure' : '';
            const expires = new Date(Date.now() + days * 864e5).toUTCString();
            document.cookie = name + '=' + encodeURIComponent(value) + '; path=/; expires=' + expires + '; SameSite=Lax' + secure;
        } catch {}
    }

    function removeCookie(name) {
        try {
            if (typeof document === 'undefined') return;
            document.cookie = name + '=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT; SameSite=Lax';
        } catch {}
    }

    let saveTimeout = null;
    function savePreferences(data) {
        if (typeof fetch === 'undefined') return;
        if (saveTimeout) clearTimeout(saveTimeout);
        saveTimeout = setTimeout(() => {
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const activeMode = root.dataset.themeMode || root.dataset.theme || 'dark';
                const activeAccent = root.dataset.themeAccent || 'crimson';
                const activeFont = root.dataset.fontPreset || 'modern';
                const payload = {
                    preferences: {
                        mode: data.mode || activeMode,
                        accent: data.accent || activeAccent,
                        font_preset: data.font_preset || activeFont
                    }
                };
                fetch('/api/v1/user/theme-preferences', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        ...(csrfToken ? { 'X-CSRF-Token': csrfToken } : {})
                    },
                    body: JSON.stringify(payload)
                }).catch(() => {});
            } catch {}
        }, 300);
    }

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
            if (dataKey === 'themeAccent') {
                const check = button.querySelector('.check-icon');
                if (check) {
                    check.classList.toggle('opacity-0', !isActive);
                }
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
        root.dataset.accent = safeAccent;

        if (isPersist) {
            localStorage.setItem('theme_accent', safeAccent);
            localStorage.setItem('admin_theme_accent', safeAccent);
            setCookie('theme_accent', safeAccent);
            setCookie('admin_theme_accent', safeAccent);
            savePreferences({ accent: safeAccent });
        }
        releaseThemeTransition();
        updatePressedState(themeAccentButtons, 'themeAccent', safeAccent);
        try {
            window.dispatchEvent(new CustomEvent('theme-accent-changed', { detail: { accent: safeAccent } }));
        } catch {}
    };

    const applyThemeMode = (mode, isPersist = true) => {
        const safeMode = availableModes.includes(mode) ? mode : 'dark';
        const currentMode = root.dataset.theme || (root.classList.contains('light') ? 'light' : (root.classList.contains('midnight') ? 'midnight' : (root.classList.contains('ocean') ? 'ocean' : 'dark')));

        if (currentMode !== safeMode) {
            root.classList.add('theme-switching');
            availableModes.forEach(m => root.classList.remove(m));
            if (safeMode === 'light') {
                root.classList.remove('dark');
                root.classList.add('light');
            } else {
                root.classList.remove('light');
                root.classList.add('dark');
                if (safeMode !== 'dark') {
                    root.classList.add(safeMode);
                }
            }
            releaseThemeTransition();
        }

        root.dataset.theme = safeMode;
        if (isPersist) {
            localStorage.setItem('theme_mode', safeMode);
            localStorage.setItem('admin_theme_mode', safeMode);
            setCookie('theme_mode', safeMode);
            setCookie('admin_theme_mode', safeMode);
            savePreferences({ mode: safeMode });
        }

        updatePressedState(themeModeButtons, 'themeMode', safeMode);
        try {
            window.dispatchEvent(new CustomEvent('theme-mode-changed', { detail: { mode: safeMode } }));
        } catch {}
    };

    const applyNavMode = (navMode, isPersist = true) => {
        const safeNav = ['sidebar', 'header'].includes(navMode) ? navMode : 'sidebar';
        if (isPersist) {
            localStorage.setItem('admin_nav_mode', safeNav);
        }
        bootstrapNavMode?.(safeNav);
        updatePressedState(navModeButtons, 'navMode', safeNav);
    };

    const applyFontPreset = (preset, isPersist = true) => {
        const safeFont = availableFonts.includes(preset) ? preset : 'modern';
        root.dataset.fontPreset = safeFont;
        if (isPersist) {
            localStorage.setItem('theme_font_preset', safeFont);
            localStorage.setItem('admin_font_preset', safeFont);
            setCookie('theme_font_preset', safeFont);
            setCookie('admin_font_preset', safeFont);
            savePreferences({ font_preset: safeFont });
        }
        updatePressedState(fontPresetButtons, 'fontPreset', safeFont);
        fontPresetButtons.forEach(btn => {
            btn.classList.toggle('active', btn.dataset.fontPreset === safeFont);
        });
        try {
            window.dispatchEvent(new CustomEvent('theme-font-preset-changed', { detail: { fontPreset: safeFont } }));
        } catch {}
    };

    const resetToDefaults = () => {
        const defaultMode = root.dataset.defaultMode || 'dark';
        const defaultAccent = root.dataset.defaultAccent || 'crimson';
        const defaultNav = root.dataset.defaultNav || 'sidebar';
        const defaultFont = root.dataset.defaultFont || 'modern';

        removeCookie('theme_mode');
        removeCookie('admin_theme_mode');
        removeCookie('theme_accent');
        removeCookie('admin_theme_accent');
        removeCookie('theme_font_preset');
        removeCookie('admin_font_preset');

        applyThemeMode(defaultMode, true);
        applyThemeAccent(defaultAccent, true);
        applyNavMode(defaultNav, true);
        applyFontPreset(defaultFont, true);

        const tabColors = document.querySelector('[data-theme-customizer-panel] [data-tab-target="colors"]');
        if (tabColors && typeof tabColors.click === 'function') {
            tabColors.click();
        }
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

        const tabBtn = e.target.closest('[data-theme-customizer-panel] [data-tab-target]');
        if (tabBtn) {
            e.preventDefault();
            e.stopPropagation();
            const target = tabBtn.dataset.tabTarget;
            const p = tabBtn.closest('[data-theme-customizer-panel]');
            if (p) {
                const tabs = p.querySelectorAll('[data-tab-target]');
                tabs.forEach(b => {
                    const isActive = b === tabBtn;
                    b.classList.toggle('active', isActive);
                    b.setAttribute('aria-selected', isActive ? 'true' : 'false');
                    if (isActive) {
                        b.removeAttribute('tabindex');
                    } else {
                        b.setAttribute('tabindex', '-1');
                    }
                });
                const panes = p.querySelectorAll('[data-tab-pane]');
                panes.forEach(pane => {
                    const isTarget = pane.dataset.tabPane === target;
                    pane.classList.toggle('hidden', !isTarget);
                    pane.classList.toggle('active', isTarget);
                });
            }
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

        const fontBtn = e.target.closest('button[data-font-preset]');
        if (fontBtn) {
            applyFontPreset(fontBtn.dataset.fontPreset);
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

    const initialMode = localStorage.getItem('theme_mode') || getCookie('theme_mode') || localStorage.getItem('admin_theme_mode') || getCookie('admin_theme_mode') || root.dataset.defaultMode || root.dataset.theme || (root.classList.contains('light') ? 'light' : 'dark');
    const initialAccent = localStorage.getItem('theme_accent') || getCookie('theme_accent') || localStorage.getItem('admin_theme_accent') || getCookie('admin_theme_accent') || root.dataset.defaultAccent || root.dataset.themeAccent || 'crimson';
    const initialNav = localStorage.getItem('admin_nav_mode') || root.dataset.defaultNav || 'sidebar';
    const initialFont = localStorage.getItem('theme_font_preset') || getCookie('theme_font_preset') || localStorage.getItem('admin_font_preset') || getCookie('admin_font_preset') || root.dataset.defaultFont || root.dataset.fontPreset || 'modern';

    updatePressedState(themeModeButtons, 'themeMode', initialMode);
    updatePressedState(themeAccentButtons, 'themeAccent', initialAccent);
    updatePressedState(navModeButtons, 'navMode', initialNav);
    updatePressedState(fontPresetButtons, 'fontPreset', initialFont);
    fontPresetButtons.forEach(btn => {
        btn.classList.toggle('active', btn.dataset.fontPreset === initialFont);
    });

    window.applyThemeAccent = applyThemeAccent;
    window.applyThemeMode = applyThemeMode;
    window.applyFontPreset = applyFontPreset;
    window.adminThemeReset = resetToDefaults;
});
