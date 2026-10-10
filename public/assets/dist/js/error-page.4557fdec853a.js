document.addEventListener('DOMContentLoaded', () => {
    const root = document.documentElement;
    const overlayOpacity = root.getAttribute('data-overlay-opacity');
    if (overlayOpacity) root['style'].setProperty('--overlay-opacity', overlayOpacity);

    document.querySelectorAll('[data-error-action]').forEach(button => {
        button.addEventListener('click', () => {
            if (button.dataset.errorAction === 'reload') {
                window.location.reload();
            }
            if (button.dataset.errorAction === 'back') {
                window.history.back();
            }
        });
    });

    const toggleTraceBtn = document.getElementById('btn-toggle-trace');
    const traceContainer = document.getElementById('trace-container');
    const traceChevron = document.getElementById('trace-chevron');

    if (toggleTraceBtn && traceContainer) {
        toggleTraceBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const isHidden = traceContainer.classList.contains('hidden');
            if (isHidden) {
                traceContainer.classList.remove('hidden');
                if (traceChevron) traceChevron.classList.add('rotate-180');
            } else {
                traceContainer.classList.add('hidden');
                if (traceChevron) traceChevron.classList.remove('rotate-180');
            }
        });
    }

    async function copyToClipboard(text) {
        if (!text) return false;
        let success = false;
        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            try {
                await navigator.clipboard.writeText(text);
                success = true;
            } catch (err) {
            }
        }
        if (success) return true;
        try {
            const textArea = document.createElement('textarea');
            textArea.value = text;
            textArea.setAttribute('readonly', '');
            textArea.className = 'error-clipboard-fallback';
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            textArea.setSelectionRange(0, text.length);
            success = document.execCommand('copy');
            document.body.removeChild(textArea);
        } catch (err) {
            success = false;
        }
        return success;
    }

    function triggerCardFeedback(card) {
        if (!card) return;
        const copyIconEl = card.querySelector('.card-copy-icon');
        card.classList.add('is-copied', 'border-emerald-500/60', 'bg-emerald-500/10');
        if (copyIconEl) {
            copyIconEl.classList.remove('fa-copy');
            copyIconEl.classList.add('fa-check');
        }
        if (card._resetTimeout) clearTimeout(card._resetTimeout);
        card._resetTimeout = setTimeout(() => {
            card.classList.remove('is-copied', 'border-emerald-500/60', 'bg-emerald-500/10');
            if (copyIconEl) {
                copyIconEl.classList.remove('fa-check');
                copyIconEl.classList.add('fa-copy');
            }
        }, 1800);
    }

    function triggerButtonFeedback(btn, textEl, iconEl) {
        if (!btn) return;
        if (iconEl) {
            if (!iconEl.dataset.originalClass) {
                iconEl.dataset.originalClass = iconEl.className;
            }
            iconEl.className = 'fa-solid fa-check text-emerald-400 text-[11px]';
        }
        if (textEl) {
            if (!textEl.dataset.originalText) {
                textEl.dataset.originalText = textEl.textContent;
            }
            textEl.textContent = btn.dataset.copiedText || 'Kopyalandı!';
        }
        btn.classList.add('btn--copied', 'border-emerald-500/50', 'bg-emerald-500/10', 'text-emerald-400');
        if (btn._resetTimeout) clearTimeout(btn._resetTimeout);
        btn._resetTimeout = setTimeout(() => {
            if (iconEl && iconEl.dataset.originalClass) {
                iconEl.className = iconEl.dataset.originalClass;
                delete iconEl.dataset.originalClass;
            }
            if (textEl && textEl.dataset.originalText) {
                textEl.textContent = textEl.dataset.originalText;
                delete textEl.dataset.originalText;
            }
            btn.classList.remove('btn--copied', 'border-emerald-500/50', 'bg-emerald-500/10', 'text-emerald-400');
        }, 1800);
    }

    const copyBtn = document.getElementById('btn-copy-error');
    if (copyBtn) {
        copyBtn.addEventListener('click', async (e) => {
            e.preventDefault();
            const rawPayloadEl = document.getElementById('raw-error-payload');
            const payload = rawPayloadEl ? rawPayloadEl.textContent || '' : '';
            await copyToClipboard(payload);
            const copyIcon = document.getElementById('copy-icon');
            const copyText = document.getElementById('copy-text');
            triggerButtonFeedback(copyBtn, copyText, copyIcon);
        });
    }

    const copyTraceBtn = document.getElementById('btn-copy-trace');
    if (copyTraceBtn) {
        copyTraceBtn.addEventListener('click', async (e) => {
            e.preventDefault();
            const rawTracePayloadEl = document.getElementById('raw-trace-payload');
            const payload = rawTracePayloadEl ? rawTracePayloadEl.textContent || '' : '';
            await copyToClipboard(payload);
            const copyTraceIcon = document.getElementById('copy-trace-icon');
            const copyTraceText = document.getElementById('copy-trace-text');
            triggerButtonFeedback(copyTraceBtn, copyTraceText, copyTraceIcon);
        });
    }

    document.querySelectorAll('[data-copyable-card]').forEach(card => {
        const handler = async (e) => {
            e.preventDefault();
            const textToCopy = card.getAttribute('data-copy-value') || card.innerText.trim();
            if (!textToCopy) return;
            await copyToClipboard(textToCopy);
            triggerCardFeedback(card);
        };
        card.addEventListener('click', handler);
        card.addEventListener('dblclick', handler);
    });

    const goBackBtn = document.getElementById('btn-go-back');
    if (goBackBtn) {
        goBackBtn.addEventListener('click', () => {
            window.history.back();
        });
    }

    function resolveInitialSakura() {
        const unified = localStorage.getItem('theme_sakura');
        if (unified !== null) {
            return unified !== 'false';
        }
        const legacyMaintenance = localStorage.getItem('maintenance_sakura');
        if (legacyMaintenance !== null) {
            localStorage.setItem('theme_sakura', legacyMaintenance);
            return legacyMaintenance !== 'false';
        }
        const legacy404 = localStorage.getItem('404_sakura');
        if (legacy404 !== null) {
            localStorage.setItem('theme_sakura', legacy404);
            return legacy404 !== 'false';
        }
        return true;
    }

    let sakuraActive = resolveInitialSakura();
    let sakuraAnimFrameId = null;

    function resizeCanvas(canvas) {
        if (!canvas) return;
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
    }

    function animateParticles() {
        const canvas = document.getElementById('sakura-canvas') || document.getElementById('particles-canvas');
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;
        const motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
        if (motionQuery.matches) sakuraActive = false;
        if (typeof motionQuery.addEventListener === 'function') {
            motionQuery.addEventListener('change', (e) => {
                if (e.matches) {
                    sakuraActive = false;
                    if (sakuraAnimFrameId !== null && typeof window.cancelAnimationFrame === 'function') {
                        window.cancelAnimationFrame(sakuraAnimFrameId);
                        sakuraAnimFrameId = null;
                    }
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                } else {
                    sakuraActive = resolveInitialSakura();
                    triggerLoop();
                }
                const btn = document.getElementById('btn-sakura-toggle');
                if (btn) {
                    btn.classList.toggle('active', sakuraActive);
                    btn.setAttribute('aria-pressed', sakuraActive ? 'true' : 'false');
                }
            });
        }

        const handleResize = () => resizeCanvas(canvas);
        window.addEventListener('resize', handleResize, { passive: true });
        handleResize();

        class Petal {
            constructor() { this.reset(); }
            reset() {
                this.x = Math.random() * canvas.width;
                this.y = -20;
                this.size = Math.random() * 8 + 6;
                this.speedX = Math.random() * 1.5 - 0.5;
                this.speedY = Math.random() * 1.2 + 0.8;
                this.angle = Math.random() * 360;
                this.spin = Math.random() * 1.5 - 0.75;
                this.opacity = Math.random() * 0.4 + 0.2;
            }
            update() {
                this.x += this.speedX + Math.sin((this.angle * Math.PI) / 180) * 0.5;
                this.y += this.speedY;
                this.angle += this.spin;
                if (this.y > canvas.height + 20 || this.x > canvas.width + 20 || this.x < -20) this.reset();
            }
            draw() {
                ctx.save();
                ctx.translate(this.x, this.y);
                ctx.rotate((this.angle * Math.PI) / 180);
                ctx.fillStyle = `rgba(244, 114, 182, ${this.opacity})`;
                ctx.beginPath();
                ctx.moveTo(0, 0);
                ctx.bezierCurveTo(this.size / 2, -this.size / 2, this.size, 0, 0, this.size * 1.3);
                ctx.bezierCurveTo(-this.size, 0, -this.size / 2, -this.size / 2, 0, 0);
                ctx.fill();
                ctx.restore();
            }
        }

        const count = window.innerWidth < 640 ? 15 : 30;
        const petals = Array.from({ length: count }, () => { const p = new Petal(); p.y = Math.random() * canvas.height; return p; });

        const loop = () => {
            if (!sakuraActive || document.hidden) { sakuraAnimFrameId = null; return; }
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            for (let i = 0; i < petals.length; i++) { petals[i].update(); petals[i].draw(); }
            sakuraAnimFrameId = typeof window.requestAnimationFrame === 'function' ? window.requestAnimationFrame(loop) : null;
        };

        const triggerLoop = () => {
            if (sakuraActive && !document.hidden && sakuraAnimFrameId === null && typeof window.requestAnimationFrame === 'function') {
                sakuraAnimFrameId = window.requestAnimationFrame(loop);
            }
        };
        triggerLoop();

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                if (sakuraAnimFrameId !== null && typeof window.cancelAnimationFrame === 'function') {
                    window.cancelAnimationFrame(sakuraAnimFrameId);
                    sakuraAnimFrameId = null;
                }
            } else {
                triggerLoop();
            }
        });

        const sakuraBtn = document.getElementById('btn-sakura-toggle');
        if (sakuraBtn) {
            sakuraBtn.classList.toggle('active', sakuraActive);
            sakuraBtn.setAttribute('aria-pressed', sakuraActive ? 'true' : 'false');
            sakuraBtn.addEventListener('click', (e) => {
                e.preventDefault();
                sakuraActive = !sakuraActive;
                localStorage.setItem('theme_sakura', sakuraActive ? 'true' : 'false');
                localStorage.setItem('maintenance_sakura', sakuraActive ? 'true' : 'false');
                localStorage.setItem('404_sakura', sakuraActive ? 'true' : 'false');
                sakuraBtn.classList.toggle('active', sakuraActive);
                sakuraBtn.setAttribute('aria-pressed', sakuraActive ? 'true' : 'false');
                if (sakuraActive) {
                    triggerLoop();
                } else {
                    if (sakuraAnimFrameId !== null && typeof window.cancelAnimationFrame === 'function') {
                        window.cancelAnimationFrame(sakuraAnimFrameId);
                        sakuraAnimFrameId = null;
                    }
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                }
            });
        }
    }

    animateParticles();

    function getEffectiveDsLevel() {
        if (window.DataSaver) {
            if (typeof window.DataSaver.getEffectiveLevel === 'function') return window.DataSaver.getEffectiveLevel();
            if (typeof window.DataSaver.getLevel === 'function') return window.DataSaver.getLevel();
        }
        const stored = localStorage.getItem('data_saver_level');
        if (stored === 'high' || stored === 'medium' || stored === 'low' || stored === 'off') return stored;
        if (stored === 'auto' || (!stored && (typeof navigator !== 'undefined' && navigator.connection && navigator.connection.saveData))) return 'high';
        return 'off';
    }

    function getEffectiveBgMode(userMode) {
        const dsLevel = getEffectiveDsLevel();
        if (dsLevel === 'high') return 'solid';
        if (userMode === 'auto') {
            if (dsLevel === 'medium') return 'solid';
            if (dsLevel === 'low') return 'static';
            return 'scrolling';
        }
        return userMode;
    }

    const bgKeys = ['auto', 'scrolling', 'static', 'solid'];
    const dsKeys = ['off', 'low', 'medium', 'high'];

    function applyBgMode(mode) {
        const effective = getEffectiveBgMode(mode);
        const wall = document.getElementById('anime-bg-wall');
        root.classList.remove('bg-mode-auto', 'bg-mode-scrolling', 'bg-mode-static', 'bg-mode-solid');
        document.body.classList.remove('bg-mode-auto', 'bg-mode-scrolling', 'bg-mode-static', 'bg-mode-solid');
        root.classList.add('bg-mode-' + effective);
        document.body.classList.add('bg-mode-' + effective);
        if (wall) {
            if (effective === 'solid') {
                wall['style'].display = 'none';
                wall.querySelectorAll('img.anime-poster-img').forEach(img => {
                    const src = img.getAttribute('src');
                    if (src) {
                        img.setAttribute('data-poster-src', src);
                        img.removeAttribute('src');
                    }
                });
            } else {
                wall['style'].display = '';
                wall.querySelectorAll('img.anime-poster-img').forEach(img => {
                    const lazySrc = img.getAttribute('data-poster-src');
                    if (lazySrc && !img.getAttribute('src')) img.setAttribute('src', lazySrc);
                });
                wall.querySelectorAll('.anime-row-track').forEach(t => {
                    t['style'].animation = effective === 'static' ? 'none' : '';
                });
            }
        }
        const idx = Math.max(0, bgKeys.indexOf(mode));
        const slider = document.getElementById('bg-mode-slider');
        const fill = document.getElementById('bg-mode-track-fill');
        const badge = document.getElementById('bg-mode-badge');
        if (slider) slider.value = String(idx);
        if (fill) fill['style'].width = ((idx / 3) * 100) + '%';
        document.querySelectorAll('.perf-slider-tick[data-bg-idx]').forEach(t => {
            const active = parseInt(t.getAttribute('data-bg-idx'), 10) === idx;
            t.classList.toggle('active', active);
            if (active && badge) badge.textContent = t.getAttribute('title') || mode;
        });
    }

    function updateDataSaverTrack(level) {
        const isAuto = level === 'auto';
        const autoCheck = document.getElementById('datasaver-auto-check');
        const wrap = document.getElementById('datasaver-track-wrap');
        const badge = document.getElementById('datasaver-badge');
        const slider = document.getElementById('datasaver-slider');
        const fill = document.getElementById('datasaver-track-fill');
        if (autoCheck) autoCheck.checked = isAuto;
        if (wrap) wrap.classList.toggle('is-disabled', isAuto);
        const effLevel = isAuto ? getEffectiveDsLevel() : level;
        const idx = Math.max(0, dsKeys.indexOf(effLevel));
        if (slider && !isAuto) slider.value = String(idx);
        if (fill) fill['style'].width = ((idx / 3) * 100) + '%';
        document.querySelectorAll('.perf-slider-tick[data-ds-idx]').forEach(t => {
            const active = parseInt(t.getAttribute('data-ds-idx'), 10) === idx;
            t.classList.toggle('active', active);
            if (active && badge) badge.textContent = isAuto ? (autoCheck && autoCheck.parentElement ? autoCheck.parentElement.textContent.trim() : 'Auto') : (t.getAttribute('title') || level);
        });
    }

    async function savePreferenceToApi(prefs) {
        try {
            const endpoint = window.__appConfig?.api?.themePreferences || document.querySelector('[data-theme-preferences-url]')?.dataset.themePreferencesUrl || '';
            if (!endpoint) return;
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';
            await fetch(endpoint, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    Accept: 'application/json'
                },
                body: JSON.stringify(prefs)
            });
        } catch (e) {}
    }

    let transitionReleaseFrame = 0;
    function triggerThemeSwitch() {
        root.classList.add('theme-switching');
        if (typeof window.requestAnimationFrame !== 'function') {
            root.classList.remove('theme-switching');
            return;
        }
        if (transitionReleaseFrame && typeof window.cancelAnimationFrame === 'function') {
            window.cancelAnimationFrame(transitionReleaseFrame);
        }
        transitionReleaseFrame = window.requestAnimationFrame(() => {
            transitionReleaseFrame = window.requestAnimationFrame(() => {
                root.classList.remove('theme-switching');
                transitionReleaseFrame = 0;
            });
        });
    }

    const drawer = document.getElementById('appearance-drawer') || document.querySelector('[data-theme-customizer-panel]') || document.getElementById('theme-customizer-panel');
    const openBtn = document.getElementById('btn-open-customizer') || document.querySelector('[data-theme-customizer-toggle]') || document.getElementById('theme-customizer-toggle');
    const closeBtn = document.getElementById('btn-close-customizer') || document.querySelector('[data-theme-customizer-close]') || document.getElementById('theme-customizer-close');

    if (drawer) {
        if (openBtn) {
            openBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                drawer.classList.remove('hidden');
                openBtn.setAttribute('aria-expanded', 'true');
            });
        }
        if (closeBtn) {
            closeBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                drawer.classList.add('hidden');
                if (openBtn) openBtn.setAttribute('aria-expanded', 'false');
            });
        }
        drawer.addEventListener('click', (e) => {
            if (e.target === drawer) {
                drawer.classList.add('hidden');
                if (openBtn) openBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    const accentMap = {
        crimson: { main: '#e11d48', glow: 'rgba(225, 29, 72, 0.2)' },
        emerald: { main: '#10b981', glow: 'rgba(16, 185, 129, 0.2)' },
        indigo: { main: '#6366f1', glow: 'rgba(99, 102, 241, 0.2)' },
        amber: { main: '#f59e0b', glow: 'rgba(245, 158, 11, 0.2)' },
        cyan: { main: '#06b6d4', glow: 'rgba(6, 182, 212, 0.2)' }
    };
    const availableAccents = ['crimson', 'emerald', 'indigo', 'amber', 'cyan'];

    let curBgMode = localStorage.getItem('theme_bg_mode') || 'auto';
    applyBgMode(curBgMode);

    let curDs = window.DataSaver ? (typeof window.DataSaver.getConfiguredLevel === 'function' ? window.DataSaver.getConfiguredLevel() : (window.DataSaver.getLevel ? window.DataSaver.getLevel() : 'off')) : (localStorage.getItem('data_saver_level') || 'off');
    updateDataSaverTrack(curDs);

    function updateThemeUI(mode) {
        const availableModes = ['dark', 'light', 'midnight', 'ocean'];
        availableModes.forEach(m => {
            root.classList.remove('mode-' + m);
            document.body.classList.remove('mode-' + m);
        });
        root.classList.remove('dark', 'light');
        document.body.classList.remove('dark', 'light');

        root.classList.add('mode-' + mode);
        document.body.classList.add('mode-' + mode);
        if (mode === 'light') {
            root.classList.add('light');
            document.body.classList.add('light');
        } else {
            root.classList.add('dark');
            document.body.classList.add('dark');
        }
        root.setAttribute('data-theme', mode);
        root.dataset.theme = mode;

        document.querySelectorAll('button[data-theme-mode]').forEach(btn => {
            const isMatch = (btn.dataset.themeMode || btn.getAttribute('data-mode-select')) === mode;
            btn.classList.toggle('active', isMatch);
            btn.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
        });
    }

    function updateAccentUI(accent) {
        const safeAccent = availableAccents.includes(accent) ? accent : 'crimson';
        availableAccents.forEach(val => root.classList.remove(`accent-${val}`));
        root.classList.add(`accent-${safeAccent}`);
        root.setAttribute('data-theme-accent', safeAccent);
        root.dataset.themeAccent = safeAccent;

        const map = accentMap[safeAccent] || accentMap.crimson;
        root['style'].setProperty('--color-primary', map.main);
        root['style'].setProperty('--primary-glow', map.glow);

        document.querySelectorAll('button[data-theme-accent]').forEach(btn => {
            const isMatch = (btn.dataset.themeAccent || btn.getAttribute('data-accent-select')) === safeAccent;
            btn.classList.toggle('active', isMatch);
            const icon = btn.querySelector('.check-icon') || btn.querySelector('.accent-check-icon');
            if (icon) icon.classList.toggle('opacity-0', !isMatch);
            btn.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
        });
    }

    document.querySelectorAll('button[data-theme-mode]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            triggerThemeSwitch();
            const mode = btn.dataset.themeMode || btn.getAttribute('data-mode-select');
            if (!mode) return;
            localStorage.setItem('theme_mode', mode);
            document.cookie = 'theme_mode=' + encodeURIComponent(mode) + '; path=/; max-age=31536000; SameSite=Lax';
            updateThemeUI(mode);
            savePreferenceToApi({ mode });
        });
    });

    document.querySelectorAll('button[data-theme-accent]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            triggerThemeSwitch();
            const accent = btn.dataset.themeAccent || btn.getAttribute('data-accent-select');
            if (!accent) return;
            localStorage.setItem('theme_accent', accent);
            document.cookie = 'theme_accent=' + encodeURIComponent(accent) + '; path=/; max-age=31536000; SameSite=Lax';
            updateAccentUI(accent);
            savePreferenceToApi({ accent });
        });
    });

    const bgSlider = document.getElementById('bg-mode-slider');
    if (bgSlider) {
        bgSlider.addEventListener('input', function () {
            curBgMode = bgKeys[parseInt(this.value, 10)] || 'auto';
            localStorage.setItem('theme_bg_mode', curBgMode);
            applyBgMode(curBgMode);
        });
    }
    document.querySelectorAll('.perf-slider-tick[data-bg-idx]').forEach(t => {
        t.addEventListener('click', function () {
            curBgMode = bgKeys[parseInt(this.getAttribute('data-bg-idx'), 10)] || 'auto';
            localStorage.setItem('theme_bg_mode', curBgMode);
            applyBgMode(curBgMode);
        });
    });

    const dsSlider = document.getElementById('datasaver-slider');
    const dsAuto = document.getElementById('datasaver-auto-check');
    const setDsLevel = (lvl) => {
        if (window.DataSaver && typeof window.DataSaver.setLevel === 'function') {
            window.DataSaver.setLevel(lvl);
        } else {
            localStorage.setItem('data_saver_level', lvl);
            document.cookie = 'data_saver_level=' + encodeURIComponent(lvl) + '; path=/; max-age=31536000; SameSite=Lax';
        }
        updateDataSaverTrack(lvl);
        applyBgMode(curBgMode);
    };
    if (dsSlider) {
        dsSlider.addEventListener('input', function () {
            if (dsAuto) dsAuto.checked = false;
            setDsLevel(dsKeys[parseInt(this.value, 10)] || 'off');
        });
    }
    document.querySelectorAll('.perf-slider-tick[data-ds-idx]').forEach(t => {
        t.addEventListener('click', function () {
            if (dsAuto) dsAuto.checked = false;
            setDsLevel(dsKeys[parseInt(this.getAttribute('data-ds-idx'), 10)] || 'off');
        });
    });
    if (dsAuto) {
        dsAuto.addEventListener('change', function () {
            setDsLevel(this.checked ? 'auto' : (dsKeys[parseInt(dsSlider ? dsSlider.value : '0', 10)] || 'off'));
        });
    }

    const initialMode = localStorage.getItem('theme_mode') || root.getAttribute('data-theme') || 'dark';
    const initialAccent = localStorage.getItem('theme_accent') || root.getAttribute('data-theme-accent') || 'crimson';
    updateThemeUI(initialMode);
    updateAccentUI(initialAccent);

    function initMouseSpotlight() {
        document.querySelectorAll('.glow-card').forEach((card) => {
            card.addEventListener('mousemove', (e) => {
                const rect = card.getBoundingClientRect();
                card['style'].setProperty('--mouse-x', (e.clientX - rect.left) + 'px');
                card['style'].setProperty('--mouse-y', (e.clientY - rect.top) + 'px');
            });
        });
    }

    initMouseSpotlight();

    const searchForm = document.querySelector('.notfound-search-form, .content-missing-search-form');
    if (searchForm) {
        const searchInput = searchForm.querySelector('input[type="search"]');
        const feedback = document.getElementById('notfound-search-feedback') || document.getElementById('content-missing-search-feedback');
        if (searchInput) {
            searchInput.addEventListener('input', () => {
                if (feedback) feedback.classList.add('hidden');
                searchInput.removeAttribute('aria-invalid');
            });
            searchForm.addEventListener('submit', (e) => {
                if (searchInput.value.trim() === '') {
                    e.preventDefault();
                    if (feedback) feedback.classList.remove('hidden');
                    searchInput.setAttribute('aria-invalid', 'true');
                    searchInput.focus();
                }
            });
        }
    }
});
