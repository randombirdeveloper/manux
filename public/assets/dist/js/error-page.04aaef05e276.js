

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-error-action]').forEach(button => {
        button.addEventListener('click', () => {
            if (button.dataset.errorAction === 'reload') {
                window.location.reload()
            }

            if (button.dataset.errorAction === 'back') {
                window.history.back()
            }
        })
    })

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
                // Fallback below
            }
        }

        if (success) return true;

        try {
            const textArea = document.createElement('textarea');
            textArea.value = text;
            textArea.setAttribute('readonly', '');
            textArea.style.position = 'fixed';
            textArea.style.top = '0';
            textArea.style.left = '0';
            textArea.style.width = '2em';
            textArea.style.height = '2em';
            textArea.style.padding = '0';
            textArea.style.border = 'none';
            textArea.style.outline = 'none';
            textArea.style.boxShadow = 'none';
            textArea.style.background = 'transparent';
            textArea.style.opacity = '0.01';

            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            textArea.setSelectionRange(0, 999999);

            success = document.execCommand('copy');
            document.body.removeChild(textArea);
        } catch (err) {
            console.error('Copy fallback failed:', err);
        }

        return success;
    }

    function showCopyTooltip(targetEl, text) {
        if (!targetEl) return;
        const msg = text || targetEl.dataset.copiedText || document.getElementById('btn-copy-error')?.dataset?.copiedText || 'Kopyalandı!';

        const existingTooltip = targetEl.querySelector('.copy-card-tooltip');
        if (existingTooltip) existingTooltip.remove();

        const tooltip = document.createElement('div');
        tooltip.className = 'copy-card-tooltip absolute -top-12 left-1/2 -translate-x-1/2 bg-dark-surface/95 border border-emerald-500/50 text-white text-xs font-bold px-3.5 py-1.5 rounded-xl z-[100] flex items-center gap-2 pointer-events-none transition-all duration-300 transform scale-90 opacity-0 translate-y-1 backdrop-blur-xl shadow-lg shadow-emerald-950/40';
        tooltip.innerHTML = `
            <span class="w-4 h-4 rounded-full bg-emerald-500 text-slate-950 font-black text-[10px] flex items-center justify-center flex-shrink-0">
                <i class="fa-solid fa-check"></i>
            </span>
            <span class="text-emerald-400 font-extrabold tracking-wide text-[11px] select-none">${msg}</span>
            <div class="absolute -bottom-1 left-1/2 -translate-x-1/2 w-2 h-2 bg-dark-surface border-r border-b border-emerald-500/50 rotate-45"></div>
        `;

        if (getComputedStyle(targetEl).position === 'static') {
            targetEl.style.position = 'relative';
        }
        targetEl.appendChild(tooltip);

        requestAnimationFrame(() => {
            tooltip.classList.remove('scale-90', 'opacity-0', 'translate-y-1');
            tooltip.classList.add('scale-100', 'opacity-100', 'translate-y-0');
        });

        setTimeout(() => {
            tooltip.classList.remove('scale-100', 'opacity-100', 'translate-y-0');
            tooltip.classList.add('scale-90', 'opacity-0', '-translate-y-1');
            setTimeout(() => tooltip.remove(), 300);
        }, 2000);
    }

    document.addEventListener('click', async (e) => {
        const copyCard = e.target.closest('[data-copyable-card]');
        if (copyCard) {
            e.preventDefault();
            e.stopPropagation();
            const textToCopy = copyCard.getAttribute('data-copy-value') || copyCard.innerText.trim();
            if (!textToCopy) return;

            await copyToClipboard(textToCopy);
            showCopyTooltip(copyCard);
            return;
        }

        const copyBtn = e.target.closest('#btn-copy-error');
        if (copyBtn) {
            e.preventDefault();
            e.stopPropagation();
            const rawPayloadEl = document.getElementById('raw-error-payload');
            const payload = rawPayloadEl ? rawPayloadEl.textContent || '' : '';
            await copyToClipboard(payload);

            const copyIcon = document.getElementById('copy-icon');
            const copyText = document.getElementById('copy-text');
            if (copyIcon) copyIcon.className = 'fa-solid fa-check text-emerald-500 text-[11px]';
            if (copyText) copyText.textContent = copyBtn.dataset.copiedText || '';
            copyBtn.classList.add('border-emerald-500/50', 'bg-emerald-500/10');
            showCopyTooltip(copyBtn, copyBtn.dataset.copiedText);

            setTimeout(() => {
                if (copyIcon) copyIcon.className = 'fa-solid fa-copy text-[11px]';
                if (copyText) copyText.textContent = copyBtn.dataset.originalText || '';
                copyBtn.classList.remove('border-emerald-500/50', 'bg-emerald-500/10');
            }, 2500);
            return;
        }

        const copyTraceBtn = e.target.closest('#btn-copy-trace');
        if (copyTraceBtn) {
            e.preventDefault();
            e.stopPropagation();
            const rawTracePayloadEl = document.getElementById('raw-trace-payload');
            const payload = rawTracePayloadEl ? rawTracePayloadEl.textContent || '' : '';
            await copyToClipboard(payload);

            const copyTraceIcon = document.getElementById('copy-trace-icon');
            const copyTraceText = document.getElementById('copy-trace-text');
            if (copyTraceIcon) copyTraceIcon.className = 'fa-solid fa-check text-emerald-500 text-[10px]';
            if (copyTraceText) copyTraceText.textContent = copyTraceBtn.dataset.copiedText || '';
            copyTraceBtn.classList.add('border-emerald-500/50', 'bg-emerald-500/10');
            showCopyTooltip(copyTraceBtn, copyTraceBtn.dataset.copiedText);

            setTimeout(() => {
                if (copyTraceIcon) copyTraceIcon.className = 'fa-solid fa-copy text-[10px]';
                if (copyTraceText) copyTraceText.textContent = copyTraceBtn.dataset.originalText || '';
                copyTraceBtn.classList.remove('border-emerald-500/50', 'bg-emerald-500/10');
            }, 2500);
            return;
        }
    });

    document.addEventListener('dblclick', async (e) => {
        const copyCard = e.target.closest('[data-copyable-card]');
        if (copyCard) {
            e.preventDefault();
            e.stopPropagation();
            const textToCopy = copyCard.getAttribute('data-copy-value') || copyCard.innerText.trim();
            if (!textToCopy) return;

            await copyToClipboard(textToCopy);
            showCopyTooltip(copyCard);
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

    const customizerToggle = document.getElementById('theme-customizer-toggle');
    const customizerPanel = document.getElementById('theme-customizer-panel');
    const customizerClose = document.getElementById('theme-customizer-close');

    if (customizerToggle && customizerPanel) {
        customizerToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            if (langDropdown) langDropdown.classList.add('hidden');
            customizerPanel.classList.toggle('hidden');
        });

        document.addEventListener('click', (e) => {
            if (!customizerPanel.contains(e.target) && !customizerToggle.contains(e.target)) {
                customizerPanel.classList.add('hidden');
            }
        });
    }

    if (customizerClose && customizerPanel) {
        customizerClose.addEventListener('click', (e) => {
            e.stopPropagation();
            customizerPanel.classList.add('hidden');
        });
    }

    document.querySelectorAll('[data-theme-mode]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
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

    document.querySelectorAll('[data-theme-accent]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const accent = btn.dataset.themeAccent;
            localStorage.setItem('theme_accent', accent);
            updateAccentColors();
        });
    });

    const resetBtn = document.querySelector('[data-theme-reset]');
    if (resetBtn) {
        resetBtn.addEventListener('click', (e) => {
            e.stopPropagation();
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

        const accentColors = {
            crimson: {
                dark: { primary: '#eb1536', hover: '#d0102d', mutedBg: 'rgba(235, 21, 54, 0.15)', border: 'rgba(235, 21, 54, 0.4)' },
                light: { primary: '#dc2626', hover: '#b91c1c', mutedBg: 'rgba(220, 38, 38, 0.12)', border: 'rgba(220, 38, 38, 0.35)' }
            },
            emerald: {
                dark: { primary: '#10b981', hover: '#059669', mutedBg: 'rgba(16, 185, 129, 0.15)', border: 'rgba(16, 185, 129, 0.4)' },
                light: { primary: '#059669', hover: '#047857', mutedBg: 'rgba(5, 150, 105, 0.12)', border: 'rgba(5, 150, 105, 0.35)' }
            },
            indigo: {
                dark: { primary: '#6366f1', hover: '#4f46e5', mutedBg: 'rgba(99, 102, 241, 0.15)', border: 'rgba(99, 102, 241, 0.4)' },
                light: { primary: '#2563eb', hover: '#1d4ed8', mutedBg: 'rgba(37, 99, 235, 0.12)', border: 'rgba(37, 99, 235, 0.35)' }
            },
            amber: {
                dark: { primary: '#f59e0b', hover: '#d97706', mutedBg: 'rgba(245, 158, 11, 0.15)', border: 'rgba(245, 158, 11, 0.4)' },
                light: { primary: '#d97706', hover: '#b45309', mutedBg: 'rgba(217, 119, 6, 0.12)', border: 'rgba(217, 119, 6, 0.35)' }
            }
        };

        const pal = (accentColors[accent] || accentColors.crimson)[mode] || accentColors.crimson.dark;
        const root = document.documentElement;
        root.style.setProperty('--brand-primary', pal.primary);
        root.style.setProperty('--brand-hover', pal.hover);
        root.style.setProperty('--brand-muted-bg', pal.mutedBg);
        root.style.setProperty('--brand-border', pal.border);

        document.querySelectorAll('[data-theme-mode]').forEach(btn => {
            const isMatch = btn.dataset.themeMode === mode;
            btn.classList.toggle('border-brand-600', isMatch);
            btn.classList.toggle('bg-brand-600/10', isMatch);
        });

        document.querySelectorAll('[data-theme-accent]').forEach(btn => {
            const isMatch = btn.dataset.themeAccent === accent;
            const icon = btn.querySelector('.check-icon');
            if (icon) icon.classList.toggle('opacity-0', !isMatch);
            btn.classList.toggle('ring-2', isMatch);
            btn.classList.toggle('ring-white', isMatch);
        });
    }

    updateAccentColors();

    const canvas = document.getElementById('particles-canvas');
    if (canvas) {
        const ctx = canvas.getContext('2d');
        let width = canvas.width = window.innerWidth;
        let height = canvas.height = window.innerHeight;

        window.addEventListener('resize', () => {
            width = canvas.width = window.innerWidth;
            height = canvas.height = window.innerHeight;
        });

        const particles = [];
        const count = Math.min(Math.floor(width * height / 15000), 65);

        for (let i = 0; i < count; i++) {
            particles.push({
                x: Math.random() * width,
                y: Math.random() * height,
                vx: (Math.random() - 0.5) * 0.6,
                vy: (Math.random() - 0.5) * 0.6,
                radius: Math.random() * 2 + 1,
                alpha: Math.random() * 0.5 + 0.2
            });
        }

        function getBrandRgb() {
            const primary = getComputedStyle(document.documentElement).getPropertyValue('--brand-primary').trim() || '#eb1536';
            if (primary.startsWith('#')) {
                const hex = primary.replace('#', '');
                const r = parseInt(hex.substring(0, 2), 16) || 235;
                const g = parseInt(hex.substring(2, 4), 16) || 21;
                const b = parseInt(hex.substring(4, 6), 16) || 54;
                return `${r}, ${g}, ${b}`;
            }
            return '235, 21, 54';
        }

        function animateParticles() {
            ctx.clearRect(0, 0, width, height);
            const rgb = getBrandRgb();

            for (let i = 0; i < particles.length; i++) {
                const p = particles[i];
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
                    if (dist < 125) {
                        ctx.beginPath();
                        ctx.moveTo(p.x, p.y);
                        ctx.lineTo(p2.x, p2.y);
                        ctx.strokeStyle = `rgba(${rgb}, ${0.18 * (1 - dist / 125)})`;
                        ctx.lineWidth = 0.6;
                        ctx.stroke();
                    }
                }
            }
            requestAnimationFrame(animateParticles);
        }

        animateParticles();
    }
});
