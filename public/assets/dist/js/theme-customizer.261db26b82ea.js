(() => {
    const availableAccents = ['crimson', 'emerald', 'indigo', 'amber', 'cyan'];
    const root = document.documentElement;

    const getSystemPreference = () => {
        return window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
    };

    const getStoredMode = () => {
        try {
            return localStorage.getItem('theme_mode') || (root.classList.contains('light') ? 'light' : 'dark');
        } catch (err) {
            console.warn(err);
            return 'dark';
        }
    };

    const getStoredAccent = () => {
        try {
            return localStorage.getItem('theme_accent') || 'crimson';
        } catch (err) {
            console.warn(err);
            return 'crimson';
        }
    };

    const resolveEffectiveMode = (mode) => {
        if (mode === 'auto' || mode === 'system') {
            return getSystemPreference();
        }
        return mode === 'light' ? 'light' : 'dark';
    };

    const initTheme = () => {
        const rawMode = getStoredMode();
        const effectiveMode = resolveEffectiveMode(rawMode);
        const accent = getStoredAccent();
        const safeAccent = availableAccents.includes(accent) ? accent : 'crimson';

        root.classList.toggle('light', effectiveMode === 'light');
        root.classList.toggle('dark', effectiveMode !== 'light');
        root.dataset.theme = effectiveMode;
        root.dataset.themeMode = rawMode;

        availableAccents.forEach(val => root.classList.remove(`accent-${val}`));
        root.classList.add(`accent-${safeAccent}`);
    };

    initTheme();

    if (window.matchMedia) {
        window.matchMedia('(prefers-color-scheme: light)').addEventListener('change', () => {
            const rawMode = getStoredMode();
            if (rawMode === 'auto' || rawMode === 'system') {
                const effectiveMode = getSystemPreference();
                root.classList.toggle('light', effectiveMode === 'light');
                root.classList.toggle('dark', effectiveMode !== 'light');
                root.dataset.theme = effectiveMode;
            }
        });
    }

    const setupCustomizer = () => {
        let lastActiveToggle = null;
        const panel = document.querySelector('[data-theme-customizer-panel]');
        const toggleButtons = Array.from(document.querySelectorAll('[data-theme-customizer-toggle]'));
        const closeBtn = document.querySelector('[data-theme-customizer-close]');
        const modeButtons = Array.from(document.querySelectorAll('button[data-theme-mode]'));
        const accentButtons = Array.from(document.querySelectorAll('button[data-theme-accent]'));
        const resetBtn = document.querySelector('[data-theme-reset]');

        const updateButtonStates = () => {
            const storedMode = getStoredMode();
            const currentMode = storedMode === 'auto' || storedMode === 'system' ? storedMode : (root.classList.contains('light') ? 'light' : 'dark');
            const currentAccent = availableAccents.find(val => root.classList.contains(`accent-${val}`)) || 'crimson';

            modeButtons.forEach(btn => {
                const isActive = btn.dataset.themeMode === currentMode;
                btn.setAttribute('aria-pressed', String(isActive));
            });

            accentButtons.forEach(btn => {
                const isActive = btn.dataset.themeAccent === currentAccent;
                btn.setAttribute('aria-pressed', String(isActive));
                const check = btn.querySelector('.check-icon');
                if (check) {
                    check.classList.toggle('opacity-0', !isActive);
                }
            });
        };

        const syncBackendPreferences = (mode, accent) => {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const headers = {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            };
            if (csrfToken) {
                headers['X-CSRF-Token'] = csrfToken;
            }

            fetch('/api/v1/user/theme-preferences', {
                method: 'PUT',
                headers: headers,
                body: JSON.stringify({ mode: mode, accent: accent })
            }).then((res) => {
                if (!res.ok && res.status !== 401) {
                    throw new Error(String(res.status));
                }
            }).catch(() => {
                const panel = document.querySelector('[data-theme-customizer-panel]');
                const errorTitle = panel?.dataset?.swalErrorTitle || '';
                if (typeof Swal !== 'undefined' && errorTitle !== '') {
                    Swal.fire({
                        title: errorTitle,
                        icon: 'error',
                        timer: 2000,
                        showConfirmButton: false,
                        toast: true,
                        position: 'top-end'
                    });
                }
            });
        };

        const setMode = (mode) => {
            const safeRawMode = ['light', 'dark', 'auto', 'system'].includes(mode) ? mode : 'dark';
            const effectiveMode = resolveEffectiveMode(safeRawMode);
            root.classList.add('theme-switching');
            root.classList.toggle('light', effectiveMode === 'light');
            root.classList.toggle('dark', effectiveMode !== 'light');
            root.dataset.theme = effectiveMode;
            root.dataset.themeMode = safeRawMode;
            try {
                localStorage.setItem('theme_mode', safeRawMode);
            } catch (err) {
                console.warn(err);
            }
            updateButtonStates();
            syncBackendPreferences(safeRawMode, getStoredAccent());
            setTimeout(() => root.classList.remove('theme-switching'), 150);
        };

        const setAccent = (accent) => {
            const safeAccent = availableAccents.includes(accent) ? accent : 'crimson';
            availableAccents.forEach(val => root.classList.remove(`accent-${val}`));
            root.classList.add(`accent-${safeAccent}`);
            try {
                localStorage.setItem('theme_accent', safeAccent);
            } catch (err) {
                console.warn(err);
            }
            updateButtonStates();
            syncBackendPreferences(getStoredMode(), safeAccent);
        };

        const togglePanel = (show) => {
            if (!panel) return;
            const willOpen = show !== undefined ? show : panel.classList.contains('hidden');
            if (willOpen) {
                panel.classList.remove('hidden');
                toggleButtons.forEach(btn => btn.setAttribute('aria-expanded', 'true'));
            } else {
                panel.classList.add('hidden');
                toggleButtons.forEach(btn => btn.setAttribute('aria-expanded', 'false'));
            }
        };

        toggleButtons.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                lastActiveToggle = btn;
                togglePanel();
            });
        });

        closeBtn?.addEventListener('click', (e) => {
            e.stopPropagation();
            togglePanel(false);
        });

        modeButtons.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                setMode(btn.dataset.themeMode);
            });
        });

        accentButtons.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                setAccent(btn.dataset.themeAccent);
            });
        });

        const resetToDefaults = () => {
            const defaultMode = 'dark';
            const defaultAccent = 'crimson';
            root.classList.add('theme-switching');
            root.classList.remove('light');
            root.classList.add('dark');
            root.dataset.theme = defaultMode;
            root.dataset.themeMode = defaultMode;
            availableAccents.forEach(val => root.classList.remove(`accent-${val}`));
            root.classList.add(`accent-${defaultAccent}`);
            try {
                localStorage.setItem('theme_mode', defaultMode);
                localStorage.setItem('theme_accent', defaultAccent);
            } catch (err) {
                console.warn(err);
            }
            updateButtonStates();
            syncBackendPreferences(defaultMode, defaultAccent);
            setTimeout(() => root.classList.remove('theme-switching'), 150);
        };

        resetBtn?.addEventListener('click', (e) => {
            e.stopPropagation();
            resetToDefaults();
        });

        document.addEventListener('click', (e) => {
            if (panel && !panel.classList.contains('hidden')) {
                if (!panel.contains(e.target) && !toggleButtons.some(b => b.contains(e.target))) {
                    togglePanel(false);
                }
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && panel && !panel.classList.contains('hidden')) {
                togglePanel(false);
                if (lastActiveToggle && typeof lastActiveToggle.focus === 'function') {
                    lastActiveToggle.focus();
                }
            }
        });

        updateButtonStates();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setupCustomizer);
    } else {
        setupCustomizer();
    }
})();
