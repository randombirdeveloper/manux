(() => {
    const resetPageTransitionState = () => {
        if (typeof document !== 'undefined') {
            if (document.body) {
                document.body.classList.remove('is-page-transitioning');
            }
            const centerLoader = document.getElementById('spa-center-loader');
            if (centerLoader) {
                centerLoader.classList.remove('is-visible');
                centerLoader.setAttribute('aria-hidden', 'true');
            }
            const progressBar = document.getElementById('spa-progress-bar');
            if (progressBar) {
                progressBar.classList.remove('is-active', 'is-loading', 'is-swapping', 'is-finished', 'is-error');
            }
            document.dispatchEvent(new CustomEvent('app:pageReady', {
                bubbles: true,
                detail: {
                    rootElement: document.body || document,
                    targetUrl: typeof window !== 'undefined' ? window.location.href : '',
                    transitionType: 'auth'
                }
            }));
        }
    };

    const initPasswordToggle = () => {
        document.querySelectorAll('[data-password-toggle]').forEach(button => {
            if (button.dataset.toggleBound === 'true') {
                return;
            }
            button.dataset.toggleBound = 'true';
            button.addEventListener('click', () => {
                const targetId = button.getAttribute('data-password-toggle');
                const input = targetId ? document.getElementById(targetId) : button.closest('.auth-field__control')?.querySelector('input');
                if (!input) {
                    return;
                }
                const isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';
                button.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
                const showIcon = button.querySelector('[data-icon-show]');
                const hideIcon = button.querySelector('[data-icon-hide]');
                if (showIcon && hideIcon) {
                    showIcon.classList.toggle('hidden', isPassword);
                    hideIcon.classList.toggle('hidden', !isPassword);
                } else {
                    const icon = button.querySelector('i');
                    if (icon) {
                        icon.classList.toggle('fa-eye', !isPassword);
                        icon.classList.toggle('fa-eye-slash', isPassword);
                    }
                }
                const labelShow = button.getAttribute('data-label-show');
                const labelHide = button.getAttribute('data-label-hide');
                if (isPassword && labelHide) {
                    button.setAttribute('aria-label', labelHide);
                    button.title = labelHide;
                } else if (!isPassword && labelShow) {
                    button.setAttribute('aria-label', labelShow);
                    button.title = labelShow;
                }
            });
        });
    };

    const initCapsLockWarning = () => {
        const passwordInputs = document.querySelectorAll('input[type="password"]');
        passwordInputs.forEach(input => {
            if (input.dataset.capsBound === 'true') {
                return;
            }
            input.dataset.capsBound = 'true';
            const warningEl = input.closest('.auth-field')?.querySelector('[data-caps-warning]');
            if (!warningEl) {
                return;
            }
            const handleKeyEvent = (e) => {
                if (typeof e.getModifierState === 'function') {
                    const isCaps = e.getModifierState('CapsLock');
                    warningEl.classList.toggle('hidden', !isCaps);
                }
            };
            input.addEventListener('keydown', handleKeyEvent);
            input.addEventListener('keyup', handleKeyEvent);
            input.addEventListener('blur', () => {
                warningEl.classList.add('hidden');
            });
        });
    };

    const initFormSubmissionLock = () => {
        document.querySelectorAll('form.auth-form').forEach(form => {
            if (form.dataset.submitLockBound === 'true') {
                return;
            }
            form.dataset.submitLockBound = 'true';
            form.addEventListener('submit', (e) => {
                if (form.dataset.submitting === 'true') {
                    e.preventDefault();
                    return;
                }
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    form.dataset.submitting = 'true';
                    submitBtn.disabled = true;
                    submitBtn.setAttribute('aria-busy', 'true');
                    const spinner = submitBtn.querySelector('[data-spinner]');
                    if (spinner) {
                        spinner.classList.remove('hidden');
                    }
                    const textEl = submitBtn.querySelector('[data-submit-text]');
                    const loadingText = submitBtn.getAttribute('data-loading-text');
                    if (textEl && loadingText) {
                        textEl.textContent = loadingText;
                    }
                }
            });
        });
    };

    const initCountdown = () => {
        document.querySelectorAll('[data-countdown-container]').forEach(container => {
            let seconds = parseInt(container.getAttribute('data-countdown-seconds') || '0', 10);
            const targetBtn = container.querySelector('[data-resend-button]');
            const timerSpan = container.querySelector('[data-countdown-timer]');
            if (seconds <= 0 || !targetBtn) {
                if (targetBtn) {
                    targetBtn.disabled = false;
                    targetBtn.removeAttribute('aria-disabled');
                }
                return;
            }
            targetBtn.disabled = true;
            targetBtn.setAttribute('aria-disabled', 'true');
            const interval = setInterval(() => {
                seconds -= 1;
                if (timerSpan) {
                    timerSpan.textContent = String(seconds);
                }
                if (seconds <= 0) {
                    clearInterval(interval);
                    container.classList.add('hidden');
                    targetBtn.disabled = false;
                    targetBtn.removeAttribute('aria-disabled');
                    const resendReady = container.getAttribute('data-ready-container');
                    if (resendReady) {
                        const el = document.getElementById(resendReady);
                        if (el) {
                            el.classList.remove('hidden');
                        }
                    }
                }
            }, 1000);
        });
    };

    const initThemeToggle = () => {
        const root = document.documentElement;
        try {
            const savedAccent = localStorage.getItem('theme_accent');
            if (savedAccent && (['crimson', 'emerald', 'indigo', 'amber', 'cyan'].includes(savedAccent) || /^#[0-9a-fA-F]{6}$/.test(savedAccent))) {
                ['crimson', 'emerald', 'indigo', 'amber', 'cyan'].forEach(v => root.classList.remove(`accent-${v}`));
                root.classList.remove('accent-custom');
                if (/^#[0-9a-fA-F]{6}$/.test(savedAccent)) {
                    root.classList.add('accent-custom');
                } else {
                    root.classList.add(`accent-${savedAccent}`);
                }
                root.dataset.themeAccent = savedAccent;
            }

            const savedMode = localStorage.getItem('theme_mode');
            if (savedMode && ['dark', 'light', 'midnight', 'ocean'].includes(savedMode)) {
                root.dataset.theme = savedMode;
                root.classList.toggle('light', savedMode === 'light');
                root.classList.toggle('dark', savedMode !== 'light');
            }
        } catch (_) {}

        document.querySelectorAll('[data-theme-toggle]').forEach(toggle => {
            if (toggle.dataset.toggleBound === 'true') {
                return;
            }
            toggle.dataset.toggleBound = 'true';
            toggle.addEventListener('click', () => {
                let nextMode = 'dark';
                if (window.ThemeManager && typeof window.ThemeManager.getState === 'function' && typeof window.ThemeManager.apply === 'function') {
                    const state = window.ThemeManager.getState();
                    nextMode = state.mode === 'dark' ? 'light' : 'dark';
                    window.ThemeManager.apply({ mode: nextMode });
                } else {
                    const currentMode = root.getAttribute('data-theme') || (root.classList.contains('dark') ? 'dark' : 'light');
                    nextMode = currentMode === 'dark' ? 'light' : 'dark';
                    root.setAttribute('data-theme', nextMode);
                    root.classList.toggle('light', nextMode === 'light');
                    root.classList.toggle('dark', nextMode !== 'light');
                    try {
                        localStorage.setItem('theme_mode', nextMode);
                        document.cookie = 'theme_mode=' + nextMode + ';path=/;max-age=31536000;SameSite=Lax';
                    } catch (_) {}
                }
                const sun = toggle.querySelector('[data-icon-sun]');
                const moon = toggle.querySelector('[data-icon-moon]');
                if (sun && moon) {
                    sun.classList.toggle('hidden', nextMode !== 'dark');
                    moon.classList.toggle('hidden', nextMode === 'dark');
                }
            });
        });
    };

    const initNotifications = () => {
        const swalElements = document.querySelectorAll('[data-swal-type]');
        if (typeof window.Swal !== 'undefined') {
            const config = document.querySelector('[data-swal-config]')?.dataset || {};
            const swalMixin = window.Swal.mixin({
                confirmButtonText: config.swalOk || '',
                cancelButtonText: config.swalCancel || '',
                customClass: {
                    popup: 'swal2-custom-popup',
                    title: 'swal2-custom-title',
                    htmlContainer: 'swal2-custom-html',
                    confirmButton: 'auth-btn auth-btn--primary auth-btn--sm',
                    cancelButton: 'auth-btn auth-btn--secondary auth-btn--sm'
                },
                buttonsStyling: false
            });

            swalElements.forEach(el => {
                const type = el.getAttribute('data-swal-type') || 'info';
                const title = el.getAttribute('data-swal-title') || '';
                const text = el.getAttribute('data-swal-text') || el.innerText || '';
                const isToast = el.hasAttribute('data-swal-toast');
                swalMixin.fire({
                    icon: type,
                    title: title,
                    text: text,
                    toast: isToast,
                    position: isToast ? 'top-end' : 'center',
                    showConfirmButton: !isToast,
                    timer: isToast ? 3500 : undefined,
                    timerProgressBar: isToast
                });
            });
        }
    };

    const init = () => {
        resetPageTransitionState();
        initPasswordToggle();
        initCapsLockWarning();
        initFormSubmissionLock();
        initCountdown();
        initThemeToggle();
        initNotifications();
    };

    if (typeof window !== 'undefined') {
        window.initAuth = init;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    document.addEventListener('htmx:after:swap', () => {
        if (document.querySelector('[data-auth-form], .auth-shell, .auth-card')) {
            init();
        }
    });
})();
