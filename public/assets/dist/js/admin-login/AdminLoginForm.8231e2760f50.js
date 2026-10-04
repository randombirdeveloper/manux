export class AdminLoginForm {
    static initClock() {
        const clockEl = document.getElementById('admin-login-server-clock') || document.getElementById('maintenance-server-clock')
        if (!clockEl) return
        const pad = n => n < 10 ? '0' + n : String(n)
        window.setInterval(() => {
            const now = new Date()
            clockEl.textContent = pad(now.getUTCHours()) + ':' + pad(now.getUTCMinutes()) + ':' + pad(now.getUTCSeconds()) + ' UTC'
        }, 1000)
    }

    static initCountdown() {
        const bodyEl = document.body || document.documentElement
        const countdown = document.getElementById('countdown-text')
        const redirectLink = document.querySelector('.admin-login-btn-full, .admin-login-actions a, a.btn-m-primary')
        const countdownUrl = (bodyEl && bodyEl.dataset && bodyEl.dataset.countdownUrl) ? bodyEl.dataset.countdownUrl : (redirectLink ? (redirectLink.getAttribute('href') || '') : '')
        const countdownTemplate = (bodyEl && bodyEl.dataset && bodyEl.dataset.countdownTemplate) ? bodyEl.dataset.countdownTemplate : ':seconds saniye içinde yönlendiriliyorsunuz...'
        const countdownSeconds = Number.parseInt((bodyEl && bodyEl.dataset && bodyEl.dataset.countdownSeconds) || '5', 10)

        if (countdown && countdownUrl && countdownSeconds > 0) {
            let remaining = countdownSeconds
            const timer = window.setInterval(() => {
                remaining -= 1
                if (remaining > 0) {
                    countdown.textContent = countdownTemplate.replace(':seconds', remaining.toString())
                } else {
                    countdown.textContent = countdownTemplate.replace(':seconds', '0')
                    window.clearInterval(timer)
                    if (window.location && typeof window.location.assign === 'function') {
                        window.location.assign(countdownUrl)
                    } else if (window.location) {
                        window.location.href = countdownUrl
                    }
                }
            }, 1000)
        }
    }

    static initGlowCards() {
        if (!window.matchMedia?.('(pointer: fine)').matches) return
        document.querySelectorAll('.glow-card').forEach(card => {
            let ticking = false
            card.addEventListener('mousemove', e => {
                if (ticking) return
                ticking = true
                window.requestAnimationFrame(() => {
                    const rect = card.getBoundingClientRect()
                    card['style'].setProperty('--mouse-x', (e.clientX - rect.left) + 'px')
                    card['style'].setProperty('--mouse-y', (e.clientY - rect.top) + 'px')
                    ticking = false
                })
            })
        })
    }

    static initNotifications() {
        if (typeof window.Swal === 'undefined') return
        const metaConfig = document.querySelector('[data-swal-config]')?.dataset || {}
        const swalElements = document.querySelectorAll('[data-swal-type]:not([data-swal-processed])')

        swalElements.forEach(el => {
            el.setAttribute('data-swal-processed', 'true')
            const type = el.getAttribute('data-swal-type') || 'info'
            const title = el.getAttribute('data-swal-title') || (type === 'error' ? (metaConfig.swalError || 'Hata') : (type === 'success' ? (metaConfig.swalSuccess || 'Başarılı') : ''))
            const text = el.getAttribute('data-swal-text') || el.textContent.trim() || ''
            const isToast = el.hasAttribute('data-swal-toast')
            const okBtnText = metaConfig.swalOk || 'Tamam'

            window.Swal.fire({
                icon: type,
                title: title,
                text: text,
                toast: isToast,
                position: isToast ? 'top-end' : 'center',
                showConfirmButton: !isToast,
                confirmButtonText: okBtnText,
                timer: isToast ? 3500 : undefined,
                timerProgressBar: isToast,
                customClass: {
                    popup: 'swal2-custom-popup',
                    title: 'swal2-custom-title',
                    htmlContainer: 'swal2-custom-html',
                    confirmButton: 'btn-m-action btn-m-primary admin-btn admin-btn--primary'
                },
                buttonsStyling: false
            })
        })
    }

    static initForm() {
        const loginForm = document.querySelector('.admin-login-card form, form.admin-form')
        if (!loginForm || loginForm.dataset.swalBound === 'true') return
        loginForm.dataset.swalBound = 'true'

        loginForm.addEventListener('submit', async e => {
            e.preventDefault()

            const metaConfig = document.querySelector('[data-swal-config]')?.dataset || {}
            const cardEl = document.querySelector('.admin-login-card')
            const cardDataset = cardEl?.dataset || {}

            const usernameInput = loginForm.querySelector('input[name="username"]')
            const passwordInput = loginForm.querySelector('input[name="password"]')
            const username = usernameInput ? usernameInput.value.trim() : ''
            const password = passwordInput ? passwordInput.value : ''

            const okText = metaConfig.swalOk || cardDataset.swalOk || ''
            const validationText = cardDataset.swalValidationRequired || metaConfig.swalValidationRequired || ''
            const failedTitle = cardDataset.swalLoginFailedTitle || metaConfig.swalLoginFailedTitle || metaConfig.swalError || ''
            const successTitle = cardDataset.swalLoginSuccessTitle || metaConfig.swalLoginSuccessTitle || metaConfig.swalSuccess || ''
            const successText = cardDataset.swalLoginSuccess || metaConfig.swalLoginSuccess || ''
            const processingText = cardDataset.swalLoginProcessing || metaConfig.swalLoginProcessing || ''

            if (!username || !password) {
                if (typeof window.Swal !== 'undefined') {
                    window.Swal.fire({
                        icon: 'warning',
                        title: failedTitle,
                        text: validationText,
                        confirmButtonText: okText,
                        customClass: {
                            popup: 'swal2-custom-popup',
                            title: 'swal2-custom-title',
                            htmlContainer: 'swal2-custom-html',
                            confirmButton: 'btn-m-action btn-m-primary admin-btn admin-btn--primary'
                        },
                        buttonsStyling: false
                    })
                }
                if (!username && usernameInput) usernameInput.focus()
                else if (!password && passwordInput) passwordInput.focus()
                return
            }

            const submitBtn = loginForm.querySelector('button[type="submit"]')
            let originalContent = ''
            if (submitBtn) {
                submitBtn.disabled = true
                submitBtn.setAttribute('aria-busy', 'true')
                originalContent = submitBtn.textContent || ''
                submitBtn.replaceChildren()
                const spinnerIcon = document.createElement('i')
                spinnerIcon.className = 'fa-solid fa-circle-notch fa-spin mr-1.5'
                spinnerIcon.setAttribute('aria-hidden', 'true')
                submitBtn.appendChild(spinnerIcon)
                submitBtn.appendChild(document.createTextNode(processingText))
            }

            const restoreSubmitBtn = () => {
                if (submitBtn) {
                    submitBtn.disabled = false
                    submitBtn.removeAttribute('aria-busy')
                    if (originalContent) {
                        submitBtn.replaceChildren(document.createTextNode(originalContent))
                    }
                }
            }

            const actionUrl = loginForm.getAttribute('action') || window.location.href
            const formData = new FormData(loginForm)

            try {
                const response = await fetch(actionUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json, text/plain',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                })

                let data = null
                try {
                    data = await response.json()
                } catch {
                    data = null
                }

                if (response.ok && (!data || data.success !== false)) {
                    const finalSuccessTitle = (data && data.title) || successTitle
                    const finalSuccessMsg = (data && (data.message || data.success)) || successText
                    const redirectUrl = (data && data.redirect) || cardDataset.redirectUrl || cardDataset.adminUrl || ''

                    if (typeof window.Swal !== 'undefined') {
                        let redirected = false
                        const doRedirect = () => {
                            if (redirected) return
                            redirected = true
                            if (window.location && typeof window.location.assign === 'function') {
                                window.location.assign(redirectUrl)
                            } else if (window.location) {
                                window.location.href = redirectUrl
                            }
                        }

                        window.Swal.fire({
                            icon: 'success',
                            title: finalSuccessTitle,
                            text: finalSuccessMsg,
                            showConfirmButton: false,
                            timer: 1500,
                            timerProgressBar: true,
                            customClass: {
                                popup: 'swal2-custom-popup',
                                title: 'swal2-custom-title',
                                htmlContainer: 'swal2-custom-html'
                            }
                        }).then(() => {
                            doRedirect()
                        })

                        window.setTimeout(doRedirect, 1600)
                    } else {
                        if (window.location && typeof window.location.assign === 'function') {
                            window.location.assign(redirectUrl)
                        } else if (window.location) {
                            window.location.href = redirectUrl
                        }
                    }
                } else {
                    restoreSubmitBtn()
                    const errorMsg = (data && (data.error || data.message)) || metaConfig.swalError || ''
                    const finalFailedTitle = (data && data.title) || failedTitle

                    if (typeof window.Swal !== 'undefined') {
                        window.Swal.fire({
                            icon: 'error',
                            title: finalFailedTitle,
                            text: errorMsg,
                            confirmButtonText: okText,
                            customClass: {
                                popup: 'swal2-custom-popup',
                                title: 'swal2-custom-title',
                                htmlContainer: 'swal2-custom-html',
                                confirmButton: 'btn-m-action btn-m-primary admin-btn admin-btn--primary'
                            },
                            buttonsStyling: false
                        })
                    }

                    if (passwordInput) {
                        passwordInput.value = ''
                        passwordInput.focus()
                    }
                }
            } catch {
                restoreSubmitBtn()
                const connError = metaConfig.swalConnectionError || metaConfig.swalError || ''
                if (typeof window.Swal !== 'undefined') {
                    window.Swal.fire({
                        icon: 'error',
                        title: failedTitle,
                        text: connError,
                        confirmButtonText: okText,
                        customClass: {
                            popup: 'swal2-custom-popup',
                            title: 'swal2-custom-title',
                            htmlContainer: 'swal2-custom-html',
                            confirmButton: 'btn-m-action btn-m-primary admin-btn admin-btn--primary'
                        },
                        buttonsStyling: false
                    })
                }
            }
        })
    }
}
