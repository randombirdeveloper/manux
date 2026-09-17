
(() => {
    'use strict';

    const root = document.documentElement;
    const AVAILABLE_ACCENTS = ['crimson', 'emerald', 'indigo', 'amber', 'cyan'];
    const VALID_MODES = ['dark', 'light', 'auto', 'system'];

    const scheduleFrame = typeof window !== 'undefined' && typeof window.requestAnimationFrame === 'function'
        ? window.requestAnimationFrame.bind(window)
        : (callback) => setTimeout(callback, 0);

    const cancelFrame = typeof window !== 'undefined' && typeof window.cancelAnimationFrame === 'function'
        ? window.cancelAnimationFrame.bind(window)
        : clearTimeout;

    function safeStorage() {
        return {
            getItem(key) {
                try {
                    return typeof localStorage !== 'undefined' ? localStorage.getItem(key) : null;
                } catch {
                    return null;
                }
            },
            setItem(key, value) {
                try {
                    if (typeof localStorage !== 'undefined') {
                        localStorage.setItem(key, String(value));
                    }
                } catch {}
            },
            removeItem(key) {
                try {
                    if (typeof localStorage !== 'undefined') {
                        localStorage.removeItem(key);
                    }
                } catch {}
            }
        };
    }

    const storage = safeStorage();

    function getSystemPreference() {
        if (typeof window !== 'undefined' && window.matchMedia) {
            return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        return 'dark';
    }

    function resolveEffectiveMode(rawMode) {
        if (rawMode === 'auto' || rawMode === 'system') {
            return getSystemPreference();
        }
        return rawMode === 'light' ? 'light' : 'dark';
    }

    function isGuestUser() {
        if (typeof document === 'undefined') return true;
        const meta = document.querySelector('meta[name="user-id"]');
        if (!meta) return true;
        const id = parseInt(meta.getAttribute('content') || '0', 10);
        return isNaN(id) || id <= 0;
    }

    function createThemeManager(options = {}) {
        const keys = {
            mode: options.keys?.mode || 'theme_mode',
            accent: options.keys?.accent || 'theme_accent'
        };
        const isGuest = options.isGuest !== undefined ? options.isGuest : isGuestUser;
        const saveUrl = options.saveUrl || window.__appConfig?.api?.themePreferences || '';

        let transitionReleaseFrame = 0;
        let debounceTimer = null;
        let inFlight = false;
        let pendingSave = null;
        let hasShownSaveError = false;

        let initialRawMode = storage.getItem(keys.mode);
        const legacyTheme = storage.getItem('theme');
        if (!initialRawMode && legacyTheme) {
            initialRawMode = legacyTheme;
            storage.setItem(keys.mode, legacyTheme);
            storage.removeItem('theme');
        }
        if (!initialRawMode) {
            initialRawMode = root.dataset.themeMode || root.dataset.theme || (root.classList.contains('light') ? 'light' : 'dark');
        }
        if (!VALID_MODES.includes(initialRawMode)) {
            initialRawMode = 'dark';
        }

        let initialAccent = storage.getItem(keys.accent);
        if (!initialAccent) {
            initialAccent = AVAILABLE_ACCENTS.find(v => root.classList.contains(`accent-${v}`)) || 'crimson';
        }
        if (!AVAILABLE_ACCENTS.includes(initialAccent)) {
            initialAccent = 'crimson';
        }

        const state = {
            rawMode: initialRawMode,
            mode: resolveEffectiveMode(initialRawMode),
            accent: initialAccent
        };

        function releaseThemeTransition() {
            if (transitionReleaseFrame) {
                cancelFrame(transitionReleaseFrame);
                transitionReleaseFrame = 0;
            }
            transitionReleaseFrame = scheduleFrame(() => {
                transitionReleaseFrame = scheduleFrame(() => {
                    root.classList.remove('theme-switching');
                    transitionReleaseFrame = 0;
                });
            });
        }

        function showSaveError() {
            if (hasShownSaveError) return;
            hasShownSaveError = true;
            const panel = document.querySelector('[data-theme-customizer-panel]');
            const errorTitle = panel?.dataset?.swalErrorTitle || '';
            if (typeof window.Swal !== 'undefined' && errorTitle !== '') {
                window.Swal.fire({
                    title: errorTitle,
                    icon: 'error',
                    timer: 2000,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end'
                });
            }
        }

        async function executeSave(rawMode, accent) {
            if (inFlight) {
                pendingSave = { rawMode, accent };
                return;
            }
            inFlight = true;

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const headers = {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            };
            if (csrfToken) {
                headers['X-CSRF-Token'] = csrfToken;
            }

            const payload = {
                theme: 'default',
                preferences: {
                    mode: rawMode,
                    accent: accent
                },
                mode: rawMode,
                accent: accent
            };

            try {
                const res = await fetch(saveUrl, {
                    method: 'PUT',
                    headers: headers,
                    body: JSON.stringify(payload)
                });
                if (!res.ok && res.status !== 401 && res.status !== 403) {
                    showSaveError();
                }
            } catch {
                showSaveError();
            } finally {
                inFlight = false;
                if (pendingSave) {
                    const next = pendingSave;
                    pendingSave = null;
                    executeSave(next.rawMode, next.accent);
                }
            }
        }

        function queueSave(rawMode, accent) {
            const guestCheck = typeof isGuest === 'function' ? isGuest() : isGuest;
            if (guestCheck) return;

            if (debounceTimer) {
                clearTimeout(debounceTimer);
            }
            debounceTimer = setTimeout(() => {
                debounceTimer = null;
                executeSave(rawMode, accent);
            }, 300);
        }

        function getState() {
            return {
                mode: state.mode,
                rawMode: state.rawMode,
                accent: state.accent
            };
        }

        function syncControls(scope = document, syncMode = true, syncAccent = true) {
            if (!scope || typeof scope.querySelectorAll !== 'function') return;

            if (syncMode) {
                const modeButtons = scope.querySelectorAll('button[data-theme-mode]');
                for (let i = 0; i < modeButtons.length; i++) {
                    const btn = modeButtons[i];
                    const isActive = btn.dataset.themeMode === state.rawMode;
                    const strVal = isActive ? 'true' : 'false';
                    if (btn.getAttribute('aria-pressed') !== strVal) {
                        btn.setAttribute('aria-pressed', strVal);
                    }
                }

                const prefSelect = scope.querySelector('#theme-preferences-form select[name="mode"]');
                if (prefSelect && prefSelect.value !== state.rawMode && prefSelect.value !== state.mode) {
                    prefSelect.value = state.rawMode;
                }
            }

            if (syncAccent) {
                const accentButtons = scope.querySelectorAll('button[data-theme-accent]');
                for (let i = 0; i < accentButtons.length; i++) {
                    const btn = accentButtons[i];
                    const isActive = btn.dataset.themeAccent === state.accent;
                    const strVal = isActive ? 'true' : 'false';
                    if (btn.getAttribute('aria-pressed') !== strVal) {
                        btn.setAttribute('aria-pressed', strVal);
                    }
                    const check = btn.querySelector('.check-icon');
                    if (check) {
                        const hasOpacity0 = check.classList.contains('opacity-0');
                        if (isActive && hasOpacity0) {
                            check.classList.remove('opacity-0');
                        } else if (!isActive && !hasOpacity0) {
                            check.classList.add('opacity-0');
                        }
                    }
                }
            }
        }

        function apply(params = {}, options = {}) {
            const hasMode = params.mode !== undefined && params.mode !== null;
            const hasAccent = params.accent !== undefined && params.accent !== null;

            let nextRawMode = state.rawMode;
            let nextEffectiveMode = state.mode;
            if (hasMode) {
                nextRawMode = VALID_MODES.includes(params.mode) ? params.mode : 'dark';
                nextEffectiveMode = resolveEffectiveMode(nextRawMode);
            }

            let nextAccent = state.accent;
            if (hasAccent) {
                nextAccent = AVAILABLE_ACCENTS.includes(params.accent) ? params.accent : 'crimson';
            }

            const modeChanged = nextRawMode !== state.rawMode || nextEffectiveMode !== state.mode;
            const accentChanged = nextAccent !== state.accent;

            if (!modeChanged && !accentChanged && !options.force) {
                return false;
            }

            if (!options.skipTransitionSuppression) {
                root.classList.add('theme-switching');
                releaseThemeTransition();
            }

            if (modeChanged || options.force) {
                root.classList.toggle('light', nextEffectiveMode === 'light');
                root.classList.toggle('dark', nextEffectiveMode !== 'light');
                root.dataset.theme = nextEffectiveMode;
                root.dataset.themeMode = nextRawMode;
                state.rawMode = nextRawMode;
                state.mode = nextEffectiveMode;

                storage.setItem(keys.mode, nextRawMode);
                storage.removeItem('theme');
            }

            if (accentChanged || options.force) {
                const currentAccent = AVAILABLE_ACCENTS.find(v => root.classList.contains(`accent-${v}`));
                if (currentAccent !== nextAccent) {
                    if (currentAccent) {
                        root.classList.replace(`accent-${currentAccent}`, `accent-${nextAccent}`);
                    } else {
                        root.classList.add(`accent-${nextAccent}`);
                    }
                }
                root.dataset.themeAccent = nextAccent;
                state.accent = nextAccent;

                storage.setItem(keys.accent, nextAccent);
            }

            syncControls(document, modeChanged || options.force, accentChanged || options.force);

            if (modeChanged) {
                window.dispatchEvent(new CustomEvent('theme-mode-changed', {
                    detail: {
                        mode: nextEffectiveMode,
                        rawMode: nextRawMode
                    }
                }));
            }

            if (!options.skipSave && (modeChanged || accentChanged)) {
                queueSave(state.rawMode, state.accent);
            }

            return true;
        }

        return {
            getState,
            apply,
            syncControls,
            releaseThemeTransition
        };
    }

    const manager = createThemeManager();

    manager.apply(
        { mode: manager.getState().rawMode, accent: manager.getState().accent },
        { force: true, skipSave: true, skipTransitionSuppression: true }
    );

    window.ThemeManager = manager;
    window.createThemeManager = createThemeManager;

    let lastActiveToggle = null;
    function toggleCustomizerPanel(show) {
        const panel = document.querySelector('[data-theme-customizer-panel]');
        if (!panel) return;
        const willOpen = show !== undefined ? show : panel.classList.contains('hidden');
        const toggles = document.querySelectorAll('[data-theme-customizer-toggle], #theme-customizer-toggle');
        if (willOpen) {
            panel.classList.remove('hidden');
            toggles.forEach(btn => btn.setAttribute('aria-expanded', 'true'));
        } else {
            panel.classList.add('hidden');
            toggles.forEach(btn => btn.setAttribute('aria-expanded', 'false'));
        }
    }
    window.ThemeManager.togglePanel = toggleCustomizerPanel;

    document.addEventListener('click', (e) => {
        const headerToggle = e.target.closest('#theme-toggle, #mobile-theme-toggle, [data-theme-toggle]');
        if (headerToggle) {
            e.preventDefault();
            const current = manager.getState().mode;
            const next = current === 'light' ? 'dark' : 'light';
            manager.apply({ mode: next });
            return;
        }

        const custToggle = e.target.closest('[data-theme-customizer-toggle], #theme-customizer-toggle');
        if (custToggle) {
            e.preventDefault();
            e.stopPropagation();
            lastActiveToggle = custToggle;
            toggleCustomizerPanel();
            return;
        }

        const custClose = e.target.closest('[data-theme-customizer-close]');
        if (custClose) {
            e.preventDefault();
            e.stopPropagation();
            toggleCustomizerPanel(false);
            return;
        }

        const modeBtn = e.target.closest('button[data-theme-mode]');
        if (modeBtn) {
            e.preventDefault();
            e.stopPropagation();
            manager.apply({ mode: modeBtn.dataset.themeMode });
            return;
        }

        const accentBtn = e.target.closest('button[data-theme-accent]');
        if (accentBtn) {
            e.preventDefault();
            e.stopPropagation();
            manager.apply({ accent: accentBtn.dataset.themeAccent });
            return;
        }

        const resetBtn = e.target.closest('[data-theme-reset]');
        if (resetBtn) {
            e.preventDefault();
            e.stopPropagation();
            manager.apply({ mode: 'dark', accent: 'crimson' });
            return;
        }

        const panel = document.querySelector('[data-theme-customizer-panel]');
        if (panel && !panel.classList.contains('hidden')) {
            const toggles = Array.from(document.querySelectorAll('[data-theme-customizer-toggle], #theme-customizer-toggle'));
            if (!panel.contains(e.target) && !toggles.some(b => b.contains(e.target))) {
                toggleCustomizerPanel(false);
            }
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const panel = document.querySelector('[data-theme-customizer-panel]');
            if (panel && !panel.classList.contains('hidden')) {
                toggleCustomizerPanel(false);
                if (lastActiveToggle && typeof lastActiveToggle.focus === 'function') {
                    lastActiveToggle.focus();
                }
            }
        }
    });

    if (typeof window !== 'undefined' && window.matchMedia) {
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
            const currentRaw = manager.getState().rawMode;
            if (currentRaw === 'auto' || currentRaw === 'system') {
                manager.apply({ mode: currentRaw }, { skipSave: true });
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            manager.syncControls(document);
        });
    } else {
        manager.syncControls(document);
    }

    document.addEventListener('htmx:afterSwap', (e) => {
        const target = e.target instanceof Element ? e.target : document;
        manager.syncControls(target);
    });
    document.addEventListener('htmx:historyRestore', () => {
        manager.syncControls(document);
    });
    window.addEventListener('popstate', () => {
        manager.syncControls(document);
    });
})();
