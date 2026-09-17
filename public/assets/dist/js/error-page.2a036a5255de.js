document.addEventListener('DOMContentLoaded', () => {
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

    document.addEventListener('click', async (e) => {
        const copyCard = e.target.closest('[data-copyable-card]');
        if (copyCard) {
            e.preventDefault();
            const textToCopy = copyCard.getAttribute('data-copy-value') || copyCard.innerText.trim();
            if (!textToCopy) return;

            await copyToClipboard(textToCopy);
            triggerCardFeedback(copyCard);
            return;
        }

        const btn = e.target.closest('#btn-copy-error');
        if (btn) {
            e.preventDefault();
            const rawPayloadEl = document.getElementById('raw-error-payload');
            const payload = rawPayloadEl ? rawPayloadEl.textContent || '' : '';
            await copyToClipboard(payload);

            const copyIcon = document.getElementById('copy-icon');
            const copyText = document.getElementById('copy-text');
            triggerButtonFeedback(btn, copyText, copyIcon);
            return;
        }

        const traceBtn = e.target.closest('#btn-copy-trace');
        if (traceBtn) {
            e.preventDefault();
            const rawTracePayloadEl = document.getElementById('raw-trace-payload');
            const payload = rawTracePayloadEl ? rawTracePayloadEl.textContent || '' : '';
            await copyToClipboard(payload);

            const copyTraceIcon = document.getElementById('copy-trace-icon');
            const copyTraceText = document.getElementById('copy-trace-text');
            triggerButtonFeedback(traceBtn, copyTraceText, copyTraceIcon);
            return;
        }
    });

    const langToggleBtn = document.getElementById('error-lang-toggle');
    const langDropdown = document.getElementById('error-lang-dropdown');

    if (langToggleBtn && langDropdown) {
        langToggleBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (customizerPanel) customizerPanel.classList.add('hidden');
            langDropdown.classList.toggle('hidden');
        });

        document.addEventListener('click', (e) => {
            if (!langDropdown.contains(e.target) && !langToggleBtn.contains(e.target)) {
                langDropdown.classList.add('hidden');
            }
        });
    }

    const customizerToggle = document.querySelector('[data-theme-customizer-toggle]') || document.getElementById('theme-customizer-toggle');
    const customizerPanel = document.querySelector('[data-theme-customizer-panel]') || document.getElementById('theme-customizer-panel');
    const customizerClose = document.querySelector('[data-theme-customizer-close]') || document.getElementById('theme-customizer-close');

    if (customizerToggle && customizerPanel) {
        customizerToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            if (langDropdown) langDropdown.classList.add('hidden');
            customizerPanel.classList.toggle('hidden');
            const isOpen = !customizerPanel.classList.contains('hidden');
            customizerToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        document.addEventListener('click', (e) => {
            if (!customizerPanel.contains(e.target) && !customizerToggle.contains(e.target)) {
                customizerPanel.classList.add('hidden');
                customizerToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    if (customizerClose && customizerPanel) {
        customizerClose.addEventListener('click', (e) => {
            e.stopPropagation();
            customizerPanel.classList.add('hidden');
            if (customizerToggle) customizerToggle.setAttribute('aria-expanded', 'false');
        });
    }

    let transitionReleaseFrame = 0;
    function triggerThemeSwitch() {
        const root = document.documentElement;
        root.classList.add('theme-switching');
        if (transitionReleaseFrame) {
            cancelAnimationFrame(transitionReleaseFrame);
        }
        transitionReleaseFrame = requestAnimationFrame(() => {
            transitionReleaseFrame = requestAnimationFrame(() => {
                root.classList.remove('theme-switching');
                transitionReleaseFrame = 0;
            });
        });
    }

    const brandPalette = {
        crimson: '235, 21, 54',
        emerald: '16, 185, 129',
        indigo: '99, 102, 241',
        amber: '245, 158, 11',
        cyan: '6, 182, 212'
    };
    let cachedBrandRgb = '235, 21, 54';

    function computeBrandRgb() {
        const root = document.documentElement;
        const accent = root.dataset.themeAccent || 'crimson';
        return brandPalette[accent] || '235, 21, 54';
    }

    document.querySelectorAll('button[data-theme-mode]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            triggerThemeSwitch();
            const mode = btn.dataset.themeMode;
            const root = document.documentElement;
            if (mode === 'light') {
                root.classList.remove('dark');
                root.classList.add('light');
                localStorage.setItem('theme_mode', 'light');
            } else {
                root.classList.remove('light');
                root.classList.add('dark');
                localStorage.setItem('theme_mode', 'dark');
            }
            updateAccentColors();
        });
    });

    document.querySelectorAll('button[data-theme-accent]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            triggerThemeSwitch();
            const accent = btn.dataset.themeAccent;
            localStorage.setItem('theme_accent', accent);
            updateAccentColors();
        });
    });

    const resetBtn = document.querySelector('[data-theme-reset]');
    if (resetBtn) {
        resetBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            triggerThemeSwitch();
            localStorage.removeItem('theme_mode');
            localStorage.removeItem('theme_accent');
            const root = document.documentElement;
            root.classList.remove('light');
            root.classList.add('dark');
            updateAccentColors();
        });
    }

    function updateAccentColors() {
        const mode = document.documentElement.classList.contains('light') ? 'light' : 'dark';
        const accent = localStorage.getItem('theme_accent') || (mode === 'light' ? 'indigo' : 'crimson');
        const root = document.documentElement;
        const availableAccents = ['crimson', 'emerald', 'indigo', 'amber', 'cyan'];
        const safeAccent = availableAccents.includes(accent) ? accent : 'crimson';
        availableAccents.forEach(val => root.classList.remove(`accent-${val}`));
        root.classList.add(`accent-${safeAccent}`);
        root.dataset.theme = mode;
        root.dataset.themeAccent = safeAccent;
        cachedBrandRgb = computeBrandRgb();

        document.querySelectorAll('button[data-theme-mode]').forEach(btn => {
            const isMatch = btn.dataset.themeMode === mode;
            btn.classList.toggle('border-brand-600', isMatch);
            btn.classList.toggle('bg-brand-600/10', isMatch);
            btn.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
        });

        document.querySelectorAll('button[data-theme-accent]').forEach(btn => {
            const isMatch = btn.dataset.themeAccent === safeAccent;
            const icon = btn.querySelector('.check-icon');
            if (icon) icon.classList.toggle('opacity-0', !isMatch);
            btn.classList.toggle('ring-2', isMatch);
            btn.classList.toggle('ring-white', isMatch);
            btn.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
        });
    }

    updateAccentColors();

    const canvas = document.getElementById('particles-canvas');
    if (canvas) {
        const ctx = canvas.getContext('2d');
        if (ctx) {
            let width = 0;
            let height = 0;
            let mouse = { x: -9999, y: -9999 };
            const MOUSE_RADIUS = 130;
            const REPEL_STRENGTH = 0.85;

            const resizeCanvas = () => {
                width = canvas.width = window.innerWidth;
                height = canvas.height = window.innerHeight;
            };
            resizeCanvas();
            window.addEventListener('resize', resizeCanvas);

            const updateMouse = (clientX, clientY) => {
                mouse.x = clientX;
                mouse.y = clientY;
            };

            window.addEventListener('mousemove', (e) => {
                updateMouse(e.clientX, e.clientY);
            });
            window.addEventListener('touchmove', (e) => {
                if (e.touches && e.touches.length > 0) {
                    updateMouse(e.touches[0].clientX, e.touches[0].clientY);
                }
            }, { passive: true });
            window.addEventListener('mouseleave', () => {
                mouse.x = -9999;
                mouse.y = -9999;
            });
            window.addEventListener('touchend', () => {
                mouse.x = -9999;
                mouse.y = -9999;
            }, { passive: true });

            const particles = [];
            const count = Math.min(Math.floor((window.innerWidth * window.innerHeight) / 14000), 75);

            for (let i = 0; i < count; i++) {
                particles.push({
                    x: Math.random() * window.innerWidth,
                    y: Math.random() * window.innerHeight,
                    vx: (Math.random() - 0.5) * 0.7,
                    vy: (Math.random() - 0.5) * 0.7,
                    radius: Math.random() * 2 + 1,
                    alpha: Math.random() * 0.5 + 0.25
                });
            }

            function getBrandRgb() {
                return cachedBrandRgb;
            }

            function animateParticles() {
                ctx.clearRect(0, 0, width, height);
                const rgb = getBrandRgb();

                for (let i = 0; i < particles.length; i++) {
                    const p = particles[i];

                    const mdx = p.x - mouse.x;
                    const mdy = p.y - mouse.y;
                    const mDist = Math.sqrt(mdx * mdx + mdy * mdy);
                    if (mDist < MOUSE_RADIUS && mDist > 0) {
                        const force = (1 - mDist / MOUSE_RADIUS) * REPEL_STRENGTH;
                        p.vx += (mdx / mDist) * force;
                        p.vy += (mdy / mDist) * force;
                    }

                    p.vx *= 0.98;
                    p.vy *= 0.98;

                    const speed = Math.sqrt(p.vx * p.vx + p.vy * p.vy);
                    if (speed > 3) {
                        p.vx = (p.vx / speed) * 3;
                        p.vy = (p.vy / speed) * 3;
                    }

                    p.x += p.vx;
                    p.y += p.vy;

                    if (p.x < 0) p.x = width;
                    if (p.x > width) p.x = 0;
                    if (p.y < 0) p.y = height;
                    if (p.y > height) p.y = 0;

                    ctx.beginPath();
                    ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
                    ctx.fillStyle = `rgba(${rgb}, ${p.alpha})`;
                    ctx.fill();

                    for (let j = i + 1; j < particles.length; j++) {
                        const p2 = particles[j];
                        const dx = p.x - p2.x;
                        const dy = p.y - p2.y;
                        const dist = Math.sqrt(dx * dx + dy * dy);
                        if (dist < 130) {
                            ctx.beginPath();
                            ctx.moveTo(p.x, p.y);
                            ctx.lineTo(p2.x, p2.y);
                            ctx.strokeStyle = `rgba(${rgb}, ${0.2 * (1 - dist / 130)})`;
                            ctx.lineWidth = 0.65;
                            ctx.stroke();
                        }
                    }
                }
                requestAnimationFrame(animateParticles);
            }

            animateParticles();
        }
    }
});
