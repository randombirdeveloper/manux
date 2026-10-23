
(() => {
    'use strict';

    const root = document.documentElement;
    const AVAILABLE_ACCENTS = ['crimson', 'emerald', 'indigo', 'amber', 'cyan'];
    const VALID_MODES = ['dark', 'light', 'midnight', 'ocean', 'auto', 'system'];
    const VALID_LAYOUTS = ['classic', 'sidebar'];
    const AVAILABLE_FONT_PRESETS = ['modern', 'jakarta', 'editorial'];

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

    function getSafeCookie(name) {
        try {
            if (typeof document === 'undefined' || !document.cookie) return null;
            const match = document.cookie.match(new RegExp('(?:^|;\\s*)' + name.replace(/[-[\]{}()*+?.,\\^$|#\s]/g, '\\$&') + '=([^;]*)'));
            return match ? decodeURIComponent(match[1]) : null;
        } catch {
            return null;
        }
    }

    function setSafeCookie(name, value, days = 365) {
        try {
            if (typeof document === 'undefined') return;
            const secure = typeof window !== 'undefined' && window.location && window.location.protocol === 'https:' ? '; Secure' : '';
            const expires = new Date(Date.now() + days * 864e5).toUTCString();
            document.cookie = name + '=' + encodeURIComponent(value) + '; path=/; expires=' + expires + '; SameSite=Lax' + secure;
        } catch {}
    }

    function removeSafeCookie(name) {
        try {
            if (typeof document === 'undefined') return;
            document.cookie = name + '=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT; SameSite=Lax';
        } catch {}
    }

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
        if (rawMode === 'midnight' || rawMode === 'ocean' || rawMode === 'light') {
            return rawMode;
        }
        return 'dark';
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
            accent: options.keys?.accent || 'theme_accent',
            layout: options.keys?.layout || 'forum_layout_mode',
            communityPosition: options.keys?.communityPosition || 'community_layout_position',
            fontPreset: options.keys?.fontPreset || 'theme_font_preset'
        };
        const isGuest = options.isGuest !== undefined ? options.isGuest : isGuestUser;
        const getSaveUrl = () => {
            if (options.saveUrl) return options.saveUrl;
            if (window.__appConfig?.api?.themePreferences) return window.__appConfig.api.themePreferences;
            try {
                const meta = document.querySelector('meta[name="app-config"]');
                if (meta?.content) {
                    const parsed = JSON.parse(meta.content);
                    window.__appConfig = parsed;
                    if (parsed?.api?.themePreferences) return parsed.api.themePreferences;
                }
            } catch (_) {}
            const formAction = document.querySelector('#theme-preferences-form')?.getAttribute('action');
            if (formAction) return formAction;
            return '';
        };

        let transitionReleaseFrame = 0;
        let debounceTimer = null;
        let inFlight = false;
        let pendingSave = null;
        let hasShownSaveError = false;

        const listeners = {};
        function on(event, callback) {
            if (typeof callback !== 'function') return;
            if (!listeners[event]) listeners[event] = [];
            listeners[event].push(callback);
        }
        function off(event, callback) {
            if (!listeners[event]) return;
            listeners[event] = listeners[event].filter(cb => cb !== callback);
        }
        function emit(event, data) {
            if (!listeners[event]) return;
            listeners[event].forEach(cb => {
                try { cb(data); } catch (_) {}
            });
        }

        let initialRawMode = getSafeCookie(keys.mode) || storage.getItem(keys.mode);
        const legacyTheme = storage.getItem('theme');
        if (!initialRawMode && legacyTheme) {
            initialRawMode = legacyTheme;
            storage.setItem(keys.mode, legacyTheme);
            setSafeCookie(keys.mode, legacyTheme);
            storage.removeItem('theme');
        }
        if (!initialRawMode) {
            initialRawMode = root.dataset.themeMode || root.dataset.theme || (root.classList.contains('light') ? 'light' : (root.classList.contains('midnight') ? 'midnight' : (root.classList.contains('ocean') ? 'ocean' : 'dark')));
        }
        if (!VALID_MODES.includes(initialRawMode)) {
            initialRawMode = 'dark';
        }

        let initialAccent = getSafeCookie(keys.accent) || storage.getItem(keys.accent);
        if (!initialAccent) {
            initialAccent = root.dataset.themeAccent || AVAILABLE_ACCENTS.find(v => root.classList.contains(`accent-${v}`)) || window.__appConfig?.themeDefaults?.accent || 'crimson';
        }
        if (!AVAILABLE_ACCENTS.includes(initialAccent) && !/^#[0-9a-fA-F]{6}$/.test(initialAccent)) {
            initialAccent = window.__appConfig?.themeDefaults?.accent || 'crimson';
        }

        let initialLayout = getSafeCookie(keys.layout) || getSafeCookie('layout_mode') || storage.getItem(keys.layout);
        if (!VALID_LAYOUTS.includes(initialLayout)) {
            initialLayout = (typeof document !== 'undefined' && document.querySelector('[data-layout="sidebar"]')) ? 'sidebar' : 'classic';
        }

        let initialCommunityPosition = getSafeCookie(keys.communityPosition) || storage.getItem(keys.communityPosition);
        if (!['side', 'bottom'].includes(initialCommunityPosition)) {
            initialCommunityPosition = (typeof document !== 'undefined' && document.querySelector('[data-community-position="bottom"][aria-pressed="true"]')) ? 'bottom' : 'side';
        }

        let initialFontPreset = getSafeCookie(keys.fontPreset) || storage.getItem(keys.fontPreset);
        if (!initialFontPreset) {
            initialFontPreset = root.dataset.fontPreset || window.__appConfig?.themeDefaults?.font_preset || 'modern';
        }
        if (!AVAILABLE_FONT_PRESETS.includes(initialFontPreset)) {
            initialFontPreset = 'modern';
        }

        const state = {
            rawMode: initialRawMode,
            mode: resolveEffectiveMode(initialRawMode),
            accent: initialAccent,
            layout: initialLayout,
            communityPosition: initialCommunityPosition,
            fontPreset: initialFontPreset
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

        async function executeSave(rawMode, accent, layoutMode, fontPreset) {
            const saveUrl = getSaveUrl();
            if (!saveUrl) {
                return;
            }

            if (inFlight) {
                pendingSave = { rawMode, accent, layoutMode, fontPreset };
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

            const activeLayout = layoutMode || state.layout;
            const activeFontPreset = fontPreset || state.fontPreset;
            const activeTheme = document.documentElement.dataset.themeName || state.theme || window.__appConfig?.activeTheme || 'default';
            const payload = {
                theme: activeTheme,
                preferences: {
                    mode: rawMode,
                    accent: accent,
                    layout_mode: activeLayout,
                    font_preset: activeFontPreset
                },
                mode: rawMode,
                accent: accent,
                layout_mode: activeLayout,
                font_preset: activeFontPreset
            };

            try {
                const res = await fetch(saveUrl, {
                    method: 'PUT',
                    headers: headers,
                    body: JSON.stringify(payload)
                });
                if (!res.ok && res.status !== 401 && res.status !== 403) {
                    console.error({
                        endpoint: saveUrl,
                        status: res.status,
                        requestId: res.headers?.get('x-request-id') || res.headers?.get('x-trace-id') || ''
                    });
                    showSaveError();
                }
            } catch (err) {
                console.error({
                    endpoint: saveUrl,
                    status: 0,
                    requestId: ''
                });
                showSaveError();
            } finally {
                inFlight = false;
                if (pendingSave) {
                    const next = pendingSave;
                    pendingSave = null;
                    executeSave(next.rawMode, next.accent, next.layoutMode, next.fontPreset);
                }
            }
        }

        async function flushSave(rawMode, accent, layoutMode, fontPreset) {
            const guestCheck = typeof isGuest === 'function' ? isGuest() : isGuest;
            if (guestCheck) return;
            if (debounceTimer) {
                clearTimeout(debounceTimer);
                debounceTimer = null;
            }
            await executeSave(rawMode, accent, layoutMode || state.layout, fontPreset || state.fontPreset);
        }

        function queueSave(rawMode, accent, layoutMode, fontPreset) {
            const guestCheck = typeof isGuest === 'function' ? isGuest() : isGuest;
            if (guestCheck) return;

            if (debounceTimer) {
                clearTimeout(debounceTimer);
            }
            debounceTimer = setTimeout(() => {
                debounceTimer = null;
                executeSave(rawMode, accent, layoutMode || state.layout, fontPreset || state.fontPreset);
            }, 300);
        }

        function getState() {
            return {
                mode: state.mode,
                rawMode: state.rawMode,
                accent: state.accent,
                layout: state.layout,
                communityPosition: state.communityPosition,
                fontPreset: state.fontPreset
            };
        }

        function syncControls(scope = document, syncMode = true, syncAccent = true, syncLayout = true, syncCommunity = true, syncDataSaver = null, syncFontPreset = true) {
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

                scope.querySelectorAll('.theme-mode-wrap').forEach((wrap) => {
                    if (typeof wrap.__updateThemeModeWrap === 'function') {
                        wrap.__updateThemeModeWrap(state.mode);
                    }
                });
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

            if (syncLayout) {
                const layoutButtons = scope.querySelectorAll('button[data-theme-layout]');
                for (let i = 0; i < layoutButtons.length; i++) {
                    const btn = layoutButtons[i];
                    const isActive = btn.dataset.themeLayout === state.layout;
                    const strVal = isActive ? 'true' : 'false';
                    if (btn.getAttribute('aria-pressed') !== strVal) {
                        btn.setAttribute('aria-pressed', strVal);
                    }
                }
            }

            if (syncCommunity) {
                const commButtons = scope.querySelectorAll('button[data-community-position]');
                for (let i = 0; i < commButtons.length; i++) {
                    const btn = commButtons[i];
                    const isActive = btn.dataset.communityPosition === state.communityPosition;
                    const strVal = isActive ? 'true' : 'false';
                    if (btn.getAttribute('aria-pressed') !== strVal) {
                        btn.setAttribute('aria-pressed', strVal);
                    }
                }
            }

            if (syncFontPreset) {
                const fontButtons = scope.querySelectorAll('button[data-font-preset]');
                for (let i = 0; i < fontButtons.length; i++) {
                    const btn = fontButtons[i];
                    const isActive = btn.dataset.fontPreset === state.fontPreset;
                    const strVal = isActive ? 'true' : 'false';
                    if (btn.getAttribute('aria-pressed') !== strVal) {
                        btn.setAttribute('aria-pressed', strVal);
                    }
                    btn.classList.toggle('active', isActive);
                }
            }

            const shouldSyncDataSaver = syncDataSaver !== null ? syncDataSaver : (syncMode && syncAccent && syncLayout && syncCommunity && syncFontPreset);
            if (shouldSyncDataSaver && window.DataSaver && typeof window.DataSaver.syncControls === 'function') {
                window.DataSaver.syncControls();
            }
        }

        function applyFontPreset(targetPreset, options = {}) {
            if (!AVAILABLE_FONT_PRESETS.includes(targetPreset)) {
                return false;
            }

            const presetChanged = targetPreset !== state.fontPreset;
            if (!presetChanged && !options.force) {
                return false;
            }

            state.fontPreset = targetPreset;
            root.dataset.fontPreset = targetPreset;
            storage.setItem(keys.fontPreset, targetPreset);
            setSafeCookie(keys.fontPreset, targetPreset);

            syncControls(document, false, false, false, false, null, true);

            if (typeof window !== 'undefined') {
                window.dispatchEvent(new CustomEvent('theme-font-preset-changed', {
                    detail: { fontPreset: targetPreset }
                }));
            }
            emit('fontPresetChange', { fontPreset: targetPreset });
            emit('font-preset-changed', { fontPreset: targetPreset });

            if (!options.skipSave) {
                queueSave(state.rawMode, state.accent, state.layout, state.fontPreset);
            }

            return true;
        }

        function applyLayout(targetLayout, options = {}) {
            if (!VALID_LAYOUTS.includes(targetLayout)) {
                return false;
            }

            const layoutChanged = targetLayout !== state.layout;
            if (!layoutChanged && !options.force) {
                return false;
            }

            state.layout = targetLayout;
            storage.setItem(keys.layout, targetLayout);
            storage.setItem('layout_mode', targetLayout);
            setSafeCookie(keys.layout, targetLayout);
            setSafeCookie('layout_mode', targetLayout);

            syncControls(document, false, false, true, false, false);

            if (typeof window !== 'undefined') {
                window.dispatchEvent(new CustomEvent('theme-layout-changed', {
                    detail: { layout: targetLayout }
                }));
            }
            emit('layoutChange', { layout: targetLayout });
            emit('layout-changed', { layout: targetLayout });

            if (!options.skipSave) {
                if (!options.skipReload && layoutChanged) {
                    flushSave(state.rawMode, state.accent, state.layout).then(() => {
                        try {
                            if (typeof window !== 'undefined' && window.location && typeof window.location.reload === 'function') {
                                window.location.reload();
                            }
                        } catch {}
                    });
                    return true;
                }
                queueSave(state.rawMode, state.accent, state.layout);
            }

            if (!options.skipReload && layoutChanged) {
                try {
                    if (typeof window !== 'undefined' && window.location && typeof window.location.reload === 'function') {
                        window.location.reload();
                    }
                } catch {}
            }

            return true;
        }

        function applyCommunityPosition(targetPosition, options = {}) {
            if (!['side', 'bottom'].includes(targetPosition)) {
                return false;
            }

            const positionChanged = targetPosition !== state.communityPosition;
            if (!positionChanged && !options.force) {
                return false;
            }

            state.communityPosition = targetPosition;
            storage.setItem(keys.communityPosition, targetPosition);
            setSafeCookie(keys.communityPosition, targetPosition);

            syncControls(document, false, false, false, true, false);

            if (typeof window !== 'undefined') {
                window.dispatchEvent(new CustomEvent('community-position-changed', {
                    detail: { position: targetPosition }
                }));
            }
            emit('communityPositionChange', { position: targetPosition });
            emit('community-position-changed', { position: targetPosition });

            if (!options.skipReload && positionChanged) {
                try {
                    if (typeof window !== 'undefined' && window.location && typeof window.location.reload === 'function') {
                        window.location.reload();
                    }
                } catch {}
            }

            return true;
        }

        function apply(params = {}, options = {}) {
            const hasMode = params.mode !== undefined && params.mode !== null;
            const hasAccent = params.accent !== undefined && params.accent !== null;
            const hasLayout = params.layout !== undefined && params.layout !== null;
            const hasFontPreset = params.fontPreset !== undefined && params.fontPreset !== null;

            if (hasLayout) {
                applyLayout(params.layout, options);
            }

            if (hasFontPreset) {
                applyFontPreset(params.fontPreset, options);
            }

            let nextRawMode = state.rawMode;
            let nextEffectiveMode = state.mode;
            if (hasMode) {
                nextRawMode = VALID_MODES.includes(params.mode) ? params.mode : 'dark';
                nextEffectiveMode = resolveEffectiveMode(nextRawMode);
            }

            let nextAccent = state.accent;
            if (hasAccent) {
                nextAccent = (AVAILABLE_ACCENTS.includes(params.accent) || /^#[0-9a-fA-F]{6}$/.test(params.accent)) ? params.accent : (window.__appConfig?.themeDefaults?.accent || 'crimson');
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
                root.classList.toggle('midnight', nextEffectiveMode === 'midnight');
                root.classList.toggle('ocean', nextEffectiveMode === 'ocean');
                root.dataset.theme = nextEffectiveMode;
                root.dataset.themeMode = nextRawMode;
                state.rawMode = nextRawMode;
                state.mode = nextEffectiveMode;

                storage.setItem(keys.mode, nextRawMode);
                setSafeCookie(keys.mode, nextRawMode);
                storage.removeItem('theme');
            }

            if (accentChanged || options.force) {
                AVAILABLE_ACCENTS.forEach(v => root.classList.remove(`accent-${v}`));
                root.classList.remove('accent-custom');
                if (AVAILABLE_ACCENTS.includes(nextAccent)) {
                    root.classList.add(`accent-${nextAccent}`);
                } else if (/^#[0-9a-fA-F]{6}$/.test(nextAccent)) {
                    root.classList.add('accent-custom');
                }
                root.dataset.themeAccent = nextAccent;
                root.dataset.accent = nextAccent;
                state.accent = nextAccent;

                storage.setItem(keys.accent, nextAccent);
                setSafeCookie(keys.accent, nextAccent);
            }

            syncControls(document, modeChanged || options.force, accentChanged || options.force, hasLayout || options.force, false, false, hasFontPreset || options.force);

            if (modeChanged) {
                window.dispatchEvent(new CustomEvent('theme-mode-changed', {
                    detail: {
                        mode: nextEffectiveMode,
                        rawMode: nextRawMode
                    }
                }));
                emit('modeChange', { mode: nextEffectiveMode, rawMode: nextRawMode });
                emit('mode-changed', { mode: nextEffectiveMode, rawMode: nextRawMode });
            }

            if (accentChanged) {
                emit('accentChange', { accent: nextAccent });
                emit('accent-changed', { accent: nextAccent });
            }

            if (!options.skipSave && (modeChanged || accentChanged)) {
                queueSave(state.rawMode, state.accent, state.layout);
            }

            return true;
        }

        function cancelPendingSave() {
            if (debounceTimer) {
                clearTimeout(debounceTimer);
                debounceTimer = null;
            }
            pendingSave = null;
        }

        return {
            getState,
            apply,
            applyLayout,
            applyCommunityPosition,
            applyFontPreset,
            syncControls,
            releaseThemeTransition,
            flushSave,
            cancelPendingSave,
            on,
            off,
            keys
        };
    }

    const manager = createThemeManager();

    manager.apply(
        { mode: manager.getState().rawMode, accent: manager.getState().accent, fontPreset: manager.getState().fontPreset },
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
        let backdrop = document.querySelector('[data-theme-customizer-backdrop]');
        if (willOpen) {
            panel.classList.remove('hidden');
            toggles.forEach(btn => btn.setAttribute('aria-expanded', 'true'));
            const mobileMenu = document.getElementById('mobile-nav-menu');
            if (mobileMenu && !mobileMenu.classList.contains('hidden')) {
                mobileMenu.classList.add('hidden');
                document.body.classList.remove('menu-open');
                const menuToggle = document.getElementById('mobile-menu-toggle');
                if (menuToggle) menuToggle.setAttribute('aria-expanded', 'false');
            }
            const isMobile = typeof window !== 'undefined' && window.innerWidth <= 768;
            if (isMobile) {
                if (!backdrop && typeof document !== 'undefined') {
                    backdrop = document.createElement('div');
                    backdrop.className = 'theme-customizer-backdrop';
                    backdrop.setAttribute('data-theme-customizer-backdrop', '');
                    backdrop.addEventListener('click', () => toggleCustomizerPanel(false));
                    document.body.appendChild(backdrop);
                }
            } else if (backdrop) {
                backdrop.remove();
            }
        } else {
            panel.classList.add('hidden');
            toggles.forEach(btn => btn.setAttribute('aria-expanded', 'false'));
            if (backdrop) {
                backdrop.remove();
            }
        }
    }
    window.ThemeManager.togglePanel = toggleCustomizerPanel;

    document.addEventListener('click', (e) => {
        const headerToggle = e.target.closest('#theme-toggle, #mobile-theme-toggle, [data-theme-toggle]');
        if (headerToggle) {
            if (headerToggle.closest('.theme-mode-wrap')) {
                return;
            }
            e.preventDefault();
            const current = manager.getState().mode;
            const modes = ['midnight', 'dark', 'light', 'ocean'];
            const idx = modes.indexOf(current);
            const next = idx === -1 ? (current === 'light' ? 'dark' : 'light') : modes[(idx + 1) % modes.length];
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

        const tabBtn = e.target.closest('[data-theme-customizer-panel] [data-tab-target]');
        if (tabBtn) {
            e.preventDefault();
            e.stopPropagation();
            const target = tabBtn.dataset.tabTarget;
            const panel = tabBtn.closest('[data-theme-customizer-panel]');
            if (panel) {
                const tabs = panel.querySelectorAll('[data-tab-target]');
                for (let i = 0; i < tabs.length; i++) {
                    const b = tabs[i];
                    const isActive = b === tabBtn;
                    b.classList.toggle('active', isActive);
                    b.setAttribute('aria-selected', isActive ? 'true' : 'false');
                    if (isActive) {
                        b.removeAttribute('tabindex');
                    } else {
                        b.setAttribute('tabindex', '-1');
                    }
                }
                const panes = panel.querySelectorAll('[data-tab-pane]');
                for (let i = 0; i < panes.length; i++) {
                    const p = panes[i];
                    const isTarget = p.dataset.tabPane === target;
                    p.classList.toggle('hidden', !isTarget);
                    p.classList.toggle('active', isTarget);
                }
            }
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

        const layoutBtn = e.target.closest('button[data-theme-layout]');
        if (layoutBtn) {
            e.preventDefault();
            e.stopPropagation();
            manager.applyLayout(layoutBtn.dataset.themeLayout);
            return;
        }

        const commBtn = e.target.closest('button[data-community-position]');
        if (commBtn) {
            e.preventDefault();
            e.stopPropagation();
            manager.applyCommunityPosition(commBtn.dataset.communityPosition);
            return;
        }

        const fontBtn = e.target.closest('button[data-font-preset]');
        if (fontBtn) {
            e.preventDefault();
            e.stopPropagation();
            manager.applyFontPreset(fontBtn.dataset.fontPreset);
            return;
        }

        const resetBtn = e.target.closest('[data-theme-reset]');
        if (resetBtn) {
            e.preventDefault();
            e.stopPropagation();
            if (typeof manager.cancelPendingSave === 'function') {
                manager.cancelPendingSave();
            }
            removeSafeCookie(manager.keys.mode);
            removeSafeCookie(manager.keys.accent);
            removeSafeCookie(manager.keys.layout);
            removeSafeCookie(manager.keys.communityPosition);
            removeSafeCookie(manager.keys.fontPreset);
            removeSafeCookie('layout_mode');
            removeSafeCookie('community_layout_position');
            storage.removeItem(manager.keys.mode);
            storage.removeItem(manager.keys.accent);
            storage.removeItem(manager.keys.layout);
            storage.removeItem(manager.keys.communityPosition);
            storage.removeItem(manager.keys.fontPreset);
            storage.removeItem('layout_mode');
            storage.removeItem('community_layout_position');
            const wasSidebar = manager.getState().layout === 'sidebar';
            const wasNotSide = manager.getState().communityPosition !== 'side';
            const siteDefaults = (window.__appConfig && window.__appConfig.themeDefaults) ? window.__appConfig.themeDefaults : {};
            const defMode = siteDefaults.mode || 'dark';
            const defAccent = siteDefaults.accent || 'crimson';
            const defFontPreset = siteDefaults.font_preset || 'modern';
            manager.apply({ mode: defMode, accent: defAccent }, { skipSave: true });
            manager.applyFontPreset(defFontPreset);
            manager.applyCommunityPosition('side', { skipReload: true, skipSave: true });
            manager.applyLayout('classic', { skipReload: !wasSidebar && !wasNotSide, skipSave: true });
            const tabColors = document.querySelector('#tab-btn-colors, [data-tab-target="colors"]');
            if (tabColors && typeof tabColors.click === 'function') {
                tabColors.click();
            }
            if (window.__appConfig?.api?.themePreferences) {
                const activeTheme = document.documentElement.dataset.themeName || manager.getState().theme || window.__appConfig?.activeTheme || 'default';
                fetch(window.__appConfig.api.themePreferences, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({ theme: activeTheme, mode: null, accent: null, layout_mode: null, sidebar_position: null })
                }).catch(() => {});
            }
            return;
        }

        const previewBtn = e.target.closest('[data-instant-preview]');
        const streamRow = e.target.closest('.aurora-stream-row[data-thread-id]');
        if (streamRow && (previewBtn || !e.target.closest('a[href]'))) {
            if (previewBtn) {
                e.preventDefault();
            }
            const grid = streamRow.closest('.aurora-workspace-grid');
            if (grid) {
                grid.querySelectorAll('.aurora-stream-row.is-selected').forEach((r) => r.classList.remove('is-selected'));
                streamRow.classList.add('is-selected');
                const card = grid.querySelector('[data-inspector-thread-id]');
                if (card) {
                    const tid = streamRow.dataset.threadId || '';
                    card.setAttribute('data-inspector-thread-id', tid);
                    const idBadgeEl = card.querySelector('[data-inspector-id-badge]');
                    const titleEl = card.querySelector('[data-inspector-title]');
                    const authorEl = card.querySelector('[data-inspector-author]');
                    const repliesEl = card.querySelector('[data-inspector-replies]');
                    const viewsEl = card.querySelector('[data-inspector-views]');
                    const excerptEl = card.querySelector('[data-inspector-excerpt]');
                    const urlEl = card.querySelector('[data-inspector-url]');
                    const solvedEl = card.querySelector('[data-inspector-solved]');
                    if (idBadgeEl && tid) {
                        const prefix = idBadgeEl.getAttribute('data-prefix') || '#';
                        idBadgeEl.textContent = prefix + tid;
                    }
                    if (titleEl && streamRow.dataset.threadTitle) titleEl.textContent = streamRow.dataset.threadTitle;
                    if (authorEl && streamRow.dataset.threadAuthor) authorEl.textContent = streamRow.dataset.threadAuthor;
                    if (repliesEl && streamRow.dataset.threadReplies) repliesEl.textContent = streamRow.dataset.threadReplies;
                    if (viewsEl && streamRow.dataset.threadViews) viewsEl.textContent = streamRow.dataset.threadViews;
                    if (excerptEl && streamRow.dataset.threadExcerpt) excerptEl.textContent = streamRow.dataset.threadExcerpt;
                    if (urlEl && streamRow.dataset.threadUrl) urlEl.setAttribute('href', streamRow.dataset.threadUrl);
                    if (solvedEl) {
                        solvedEl.classList.toggle('hidden', streamRow.dataset.threadSolved !== '1');
                    }
                }
            }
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

    document.addEventListener('change', (e) => {
        const select = e.target.closest('#data-saver-level-select, select[name="data_saver_level"]');
        if (select && window.DataSaver && typeof window.DataSaver.setLevel === 'function') {
            window.DataSaver.setLevel(select.value);
        }
    });

    document.addEventListener('keydown', (e) => {
        const activeTarget = (e.target && typeof e.target.closest === 'function') ? e.target : (document.activeElement && typeof document.activeElement.closest === 'function' ? document.activeElement : null);
        const focusedTab = activeTarget?.closest('[role="tab"][data-tab-target]');
        const tabList = focusedTab?.closest('[role="tablist"]');
        if (focusedTab && tabList) {
            const tabs = Array.from(tabList.querySelectorAll('[role="tab"][data-tab-target]'));
            const currentIndex = tabs.indexOf(focusedTab);
            let nextIndex = -1;

            if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
                e.preventDefault();
                nextIndex = (currentIndex + 1) % tabs.length;
            } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
                e.preventDefault();
                nextIndex = (currentIndex - 1 + tabs.length) % tabs.length;
            } else if (e.key === 'Home') {
                e.preventDefault();
                nextIndex = 0;
            } else if (e.key === 'End') {
                e.preventDefault();
                nextIndex = tabs.length - 1;
            }

            if (nextIndex >= 0 && nextIndex !== currentIndex) {
                const targetTab = tabs[nextIndex];
                targetTab.click();
                if (typeof targetTab.focus === 'function') {
                    targetTab.focus();
                }
                return;
            }
        }

        const panel = document.querySelector('[data-theme-customizer-panel]');
        const isPanelOpen = panel && !panel.classList.contains('hidden');

        if (isPanelOpen && e.key === 'Tab') {
            const focusableEls = Array.from(panel.querySelectorAll('button:not([disabled]):not([tabindex="-1"]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')).filter(el => el.offsetParent !== null);
            if (focusableEls.length > 0) {
                const firstEl = focusableEls[0];
                const lastEl = focusableEls[focusableEls.length - 1];
                if (e.shiftKey && document.activeElement === firstEl) {
                    e.preventDefault();
                    lastEl.focus();
                    return;
                } else if (!e.shiftKey && document.activeElement === lastEl) {
                    e.preventDefault();
                    firstEl.focus();
                    return;
                }
            }
        }

        if (e.key === 'Escape') {
            if (isPanelOpen) {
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
