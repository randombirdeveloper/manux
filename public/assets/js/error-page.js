/* =========================================================
 *  MANUX GLOBAL ERROR HANDLER INTERACTIVE JAVASCRIPT
 * ========================================================= */

document.addEventListener('DOMContentLoaded', () => {
    // ---------------------------------------------------------
    // 1. Stack Trace Accordion Toggle
    // ---------------------------------------------------------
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

    // ---------------------------------------------------------
    // 2. Functional Copy Button
    // ---------------------------------------------------------
    const copyBtn = document.getElementById('btn-copy-error');
    const copyIcon = document.getElementById('copy-icon');
    const copyText = document.getElementById('copy-text');
    const rawPayloadEl = document.getElementById('raw-error-payload');

    if (copyBtn && rawPayloadEl) {
        copyBtn.addEventListener('click', async (e) => {
            e.preventDefault();
            e.stopPropagation();
            const payload = rawPayloadEl.textContent || '';
            try {
                await navigator.clipboard.writeText(payload);
                if (copyIcon) copyIcon.className = 'fa-solid fa-check text-emerald-500 text-[11px]';
                if (copyText) copyText.textContent = copyBtn.dataset.copiedText || 'Kopyalandı!';
                copyBtn.classList.add('border-emerald-500/50', 'bg-emerald-500/10');

                setTimeout(() => {
                    if (copyIcon) copyIcon.className = 'fa-solid fa-copy text-[11px]';
                    if (copyText) copyText.textContent = copyBtn.dataset.originalText || 'Kopyala';
                    copyBtn.classList.remove('border-emerald-500/50', 'bg-emerald-500/10');
                }, 2500);
            } catch (err) {
                const textArea = document.createElement('textarea');
                textArea.value = payload;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                if (copyText) copyText.textContent = copyBtn.dataset.copiedText || 'Kopyalandı!';
            }
        });
    }

    // ---------------------------------------------------------
    // 2b. Functional Copy Trace Button (Technical Details Only)
    // ---------------------------------------------------------
    const copyTraceBtn = document.getElementById('btn-copy-trace');
    const copyTraceIcon = document.getElementById('copy-trace-icon');
    const copyTraceText = document.getElementById('copy-trace-text');
    const rawTracePayloadEl = document.getElementById('raw-trace-payload');

    if (copyTraceBtn && rawTracePayloadEl) {
        copyTraceBtn.addEventListener('click', async (e) => {
            e.preventDefault();
            e.stopPropagation();
            const payload = rawTracePayloadEl.textContent || '';
            try {
                await navigator.clipboard.writeText(payload);
                if (copyTraceIcon) copyTraceIcon.className = 'fa-solid fa-check text-emerald-500 text-[10px]';
                if (copyTraceText) copyTraceText.textContent = copyTraceBtn.dataset.copiedText || 'Kopyalandı!';
                copyTraceBtn.classList.add('border-emerald-500/50', 'bg-emerald-500/10');

                setTimeout(() => {
                    if (copyTraceIcon) copyTraceIcon.className = 'fa-solid fa-copy text-[10px]';
                    if (copyTraceText) copyTraceText.textContent = copyTraceBtn.dataset.originalText || 'Kopyala';
                    copyTraceBtn.classList.remove('border-emerald-500/50', 'bg-emerald-500/10');
                }, 2500);
            } catch (err) {
                const textArea = document.createElement('textarea');
                textArea.value = payload;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                if (copyTraceText) copyTraceText.textContent = copyTraceBtn.dataset.copiedText || 'Kopyalandı!';
            }
        });
    }

    // ---------------------------------------------------------
    // 3. Custom Language Selector Dropdown with Flags
    // ---------------------------------------------------------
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

    // ---------------------------------------------------------
    // 4. Customizer Panel & Theme Mode / Accent Controls
    // ---------------------------------------------------------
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

    // Dark / Light Mode Switchers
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

    // Color Accent Palette Switchers
    document.querySelectorAll('[data-theme-accent]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const accent = btn.dataset.themeAccent;
            localStorage.setItem('theme_accent', accent);
            updateAccentColors();
        });
    });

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

        document.querySelectorAll('[data-theme-accent]').forEach(btn => {
            const isMatch = btn.dataset.themeAccent === accent;
            const icon = btn.querySelector('.check-icon');
            if (icon) icon.classList.toggle('opacity-0', !isMatch);
        });
    }

    updateAccentColors();

    // ---------------------------------------------------------
    // 5. Interactive Canvas Particles Background
    // ---------------------------------------------------------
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
