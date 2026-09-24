(() => {
    const STORAGE_KEY = 'admin_login_appearance_v1'
    const htmlEl = document.documentElement
    const bodyEl = document.body || document.documentElement
    const wallEl = document.getElementById('anime-bg-wall') || document.querySelector('.admin-login-wall')
    const spotlightEl = document.querySelector('.admin-login-spotlight')
    const overlayEl = document.querySelector('.admin-login-overlay')
    const cardEl = document.querySelector('.admin-login-card')
    const starsCanvas = document.getElementById('particles-canvas')
    const sakuraCanvas = document.getElementById('sakura-canvas')
    const ACCENTS = ['crimson', 'emerald', 'indigo', 'amber', 'cyan']
    const MODES = ['dark', 'light', 'midnight', 'ocean']
    const BG_KEYS = ['auto', 'moving_posters', 'static_posters', 'solid']

    const clockEl = document.getElementById('admin-login-server-clock') || document.getElementById('maintenance-server-clock')
    if (clockEl) {
        const pad = n => n < 10 ? '0' + n : String(n)
        window.setInterval(() => {
            const now = new Date()
            clockEl.textContent = pad(now.getUTCHours()) + ':' + pad(now.getUTCMinutes()) + ':' + pad(now.getUTCSeconds()) + ' UTC'
        }, 1000)
    }

    const countdown = document.getElementById('countdown-text')
    const redirectLink = document.querySelector('.admin-login-btn-full, .admin-login-actions a, a.btn-m-primary')
    const countdownUrl = (bodyEl && bodyEl.dataset && bodyEl.dataset.countdownUrl) ? bodyEl.dataset.countdownUrl : (redirectLink ? (redirectLink.getAttribute('href') || '') : '')
    const countdownTemplate = (bodyEl && bodyEl.dataset && bodyEl.dataset.countdownTemplate) ? bodyEl.dataset.countdownTemplate : ':seconds saniye içinde yönlendiriliyorsunuz...'
    let countdownSeconds = Number.parseInt((bodyEl && bodyEl.dataset && bodyEl.dataset.countdownSeconds) || '5', 10)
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

    if (window.matchMedia?.('(pointer: fine)').matches) {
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

    let sakuraActive = localStorage.getItem('admin_login_sakura') !== 'false'
    let animFrameId = null
    if (window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches ?? false) sakuraActive = false

    const starsCtx = starsCanvas instanceof HTMLCanvasElement ? starsCanvas.getContext('2d') : null
    const sakuraCtx = sakuraCanvas instanceof HTMLCanvasElement ? sakuraCanvas.getContext('2d') : null
    let stars = []
    let petals = []

    const resizeCanvases = () => {
        const w = window.innerWidth, h = window.innerHeight
        if (starsCanvas) { starsCanvas.width = w; starsCanvas.height = h }
        if (sakuraCanvas) { sakuraCanvas.width = w; sakuraCanvas.height = h }
    }
    window.addEventListener('resize', resizeCanvases, { passive: true })
    resizeCanvases()

    if (starsCtx && starsCanvas) {
        const count = window.innerWidth < 640 ? 35 : 70
        stars = Array.from({ length: count }, () => ({
            x: Math.random() * starsCanvas.width, y: Math.random() * starsCanvas.height,
            r: Math.random() * 1.5 + 0.5, alpha: Math.random() * 0.8 + 0.2,
            speed: Math.random() * 0.02 + 0.005, direction: Math.random() > 0.5 ? 1 : -1
        }))
    }

    class Petal {
        constructor() { this.reset() }
        reset() {
            const w = sakuraCanvas ? sakuraCanvas.width : window.innerWidth
            const h = sakuraCanvas ? sakuraCanvas.height : window.innerHeight
            this.x = Math.random() * w; this.y = -20; this.size = Math.random() * 8 + 6
            this.speedX = Math.random() * 1.5 - 0.5; this.speedY = Math.random() * 1.2 + 0.8
            this.angle = Math.random() * 360; this.spin = Math.random() * 1.5 - 0.75; this.opacity = Math.random() * 0.4 + 0.2
        }
        update() {
            const w = sakuraCanvas ? sakuraCanvas.width : window.innerWidth
            const h = sakuraCanvas ? sakuraCanvas.height : window.innerHeight
            this.x += this.speedX + Math.sin((this.angle * Math.PI) / 180) * 0.5; this.y += this.speedY; this.angle += this.spin
            if (this.y > h + 20 || this.x > w + 20 || this.x < -20) this.reset()
        }
        draw(ctx) {
            ctx.save(); ctx.translate(this.x, this.y); ctx.rotate((this.angle * Math.PI) / 180)
            ctx.fillStyle = `rgba(244, 114, 182, ${this.opacity})`; ctx.beginPath(); ctx.moveTo(0, 0)
            ctx.bezierCurveTo(this.size / 2, -this.size / 2, this.size, 0, 0, this.size * 1.3)
            ctx.bezierCurveTo(-this.size, 0, -this.size / 2, -this.size / 2, 0, 0); ctx.fill(); ctx.restore()
        }
    }

    if (sakuraCtx && sakuraCanvas) {
        const count = window.innerWidth < 640 ? 15 : 30
        petals = Array.from({ length: count }, () => { const p = new Petal(); p.y = Math.random() * sakuraCanvas.height; return p })
    }

    const renderAnimFrame = () => {
        if (document.hidden) { animFrameId = null; return }
        if (starsCtx && starsCanvas && !starsCanvas.classList.contains('hidden') && !starsCanvas.classList.contains('is-hidden')) {
            starsCtx.clearRect(0, 0, starsCanvas.width, starsCanvas.height)
            stars.forEach(s => {
                s.alpha += s.speed * s.direction
                if (s.alpha > 0.95) { s.alpha = 0.95; s.direction = -1 }
                else if (s.alpha < 0.15) { s.alpha = 0.15; s.direction = 1 }
                starsCtx.fillStyle = `rgba(255, 255, 255, ${s.alpha})`; starsCtx.beginPath(); starsCtx.arc(s.x, s.y, s.r, 0, Math.PI * 2); starsCtx.fill()
            })
        }
        if (sakuraActive && sakuraCtx && sakuraCanvas) {
            sakuraCtx.clearRect(0, 0, sakuraCanvas.width, sakuraCanvas.height)
            petals.forEach(p => { p.update(); p.draw(sakuraCtx) })
        }
        animFrameId = window.requestAnimationFrame(renderAnimFrame)
    }

    const startAnimation = () => { if (!document.hidden && animFrameId === null) animFrameId = window.requestAnimationFrame(renderAnimFrame) }
    const stopAnimation = () => {
        if (animFrameId !== null) { window.cancelAnimationFrame(animFrameId); animFrameId = null }
        if (starsCtx && starsCanvas) starsCtx.clearRect(0, 0, starsCanvas.width, starsCanvas.height)
        if (sakuraCtx && sakuraCanvas) sakuraCtx.clearRect(0, 0, sakuraCanvas.width, sakuraCanvas.height)
    }

    startAnimation()
    document.addEventListener('visibilitychange', () => {
        bodyEl.classList.toggle('admin-login-motion-paused', document.hidden)
        if (document.hidden) stopAnimation(); else startAnimation()
    })

    const sakuraBtn = document.getElementById('btn-sakura-toggle')
    if (sakuraBtn) {
        sakuraBtn.classList.toggle('active', sakuraActive)
        sakuraBtn.addEventListener('click', e => {
            e.preventDefault()
            sakuraActive = !sakuraActive
            try { localStorage.setItem('admin_login_sakura', sakuraActive ? 'true' : 'false') } catch {}
            sakuraBtn.classList.toggle('active', sakuraActive)
            if (sakuraActive) startAnimation()
            else if (sakuraCtx && sakuraCanvas) sakuraCtx.clearRect(0, 0, sakuraCanvas.width, sakuraCanvas.height)
        })
    }

    const loadPosters = () => {
        const eff = bodyEl.dataset.adminBg
        if (eff === 'solid' || eff === 'stars') return
        document.querySelectorAll('img.poster-lazy:not([data-cycle="2"])[data-src]').forEach(img => {
            img.src = img.dataset.src; img.removeAttribute('data-src')
        })
        const loadSecond = () => {
            if (typeof document === 'undefined') return
            document.querySelectorAll('img.poster-lazy[data-cycle="2"][data-src]').forEach(img => {
                img.src = img.dataset.src; img.removeAttribute('data-src')
            })
        }
        if ('requestIdleCallback' in window) window.requestIdleCallback(loadSecond, { timeout: 1500 })
        else window.setTimeout(loadSecond, 200)
    }

    const applyThemeMode = mode => {
        if (!MODES.includes(mode)) return
        htmlEl.classList.remove('dark', 'light', 'midnight', 'ocean', 'mode-dark', 'mode-light', 'mode-midnight', 'mode-ocean')
        bodyEl.classList.remove('dark', 'light', 'midnight', 'ocean', 'mode-dark', 'mode-light', 'mode-midnight', 'mode-ocean')
        htmlEl.classList.add(mode === 'light' ? 'light' : 'dark', 'mode-' + mode)
        bodyEl.classList.add(mode === 'light' ? 'light' : 'dark', 'mode-' + mode)
        htmlEl.dataset.theme = mode
        document.querySelectorAll('[data-set-mode], [data-mode-select]').forEach(b => {
            b.classList.toggle('active', (b.dataset.setMode || b.dataset.modeSelect) === mode)
        })
    }

    const applyAccent = accent => {
        if (!ACCENTS.includes(accent)) return
        ACCENTS.forEach(name => htmlEl.classList.remove(`accent-${name}`))
        htmlEl.classList.add(`accent-${accent}`)
        htmlEl.dataset.themeAccent = accent
        document.querySelectorAll('[data-set-accent], [data-accent-select]').forEach(b => {
            b.classList.toggle('active', (b.dataset.setAccent || b.dataset.accentSelect) === accent)
        })
    }

    const getEffectiveDsLevel = () => {
        if (window.DataSaver?.getEffectiveLevel) return window.DataSaver.getEffectiveLevel()
        const stored = localStorage.getItem('data_saver_level')
        if (['high', 'medium', 'low', 'off'].includes(stored)) return stored
        if (stored === 'auto' || (!stored && navigator.connection?.saveData)) return 'high'
        return 'off'
    }

    const getEffectiveBgMode = userMode => {
        const ds = getEffectiveDsLevel()
        if (ds === 'high') return 'solid'
        if (userMode === 'auto') {
            if (ds === 'medium') return 'solid'
            if (ds === 'low') return 'static_posters'
            return 'moving_posters'
        }
        return userMode === 'scrolling' ? 'moving_posters' : (userMode === 'static' ? 'static_posters' : userMode)
    }

    const applyBackground = bg => {
        const eff = getEffectiveBgMode(bg)
        bodyEl.dataset.adminBg = eff
        const showWall = (eff === 'moving_posters' || eff === 'static_posters')
        if (wallEl) { wallEl.classList.toggle('hidden', !showWall); wallEl.classList.toggle('is-hidden', !showWall) }
        if (spotlightEl) { spotlightEl.classList.toggle('hidden', !showWall); spotlightEl.classList.toggle('is-hidden', !showWall) }
        if (overlayEl) { overlayEl.classList.toggle('hidden', !showWall); overlayEl.classList.toggle('is-hidden', !showWall) }
        if (starsCanvas) { starsCanvas.classList.toggle('hidden', eff !== 'stars'); starsCanvas.classList.toggle('is-hidden', eff !== 'stars') }
        if (showWall) loadPosters()

        const normalizedBg = bg === 'scrolling' ? 'moving_posters' : (bg === 'static' ? 'static_posters' : bg)
        const idx = Math.max(0, BG_KEYS.indexOf(normalizedBg))
        const slider = document.getElementById('bg-mode-slider'), fill = document.getElementById('bg-mode-track-fill'), badge = document.getElementById('bg-mode-badge')
        if (slider) slider.value = String(idx)
        if (fill) fill['style'].setProperty('width', ((idx / (BG_KEYS.length - 1)) * 100) + '%')
        document.querySelectorAll('.perf-slider-tick[data-bg-idx], [data-set-bg]').forEach(t => {
            const key = t.dataset.setBg || t.dataset.bgKey
            const active = key ? key === normalizedBg : Number.parseInt(t.dataset.bgIdx || '0', 10) === idx
            t.classList.toggle('active', active)
            if (active && badge) badge.textContent = t.title || t.textContent.trim()
        })
    }

    const applyCardWidth = width => {
        const num = Number.parseInt(width, 10)
        if (num >= 360 && num <= 640) htmlEl.dataset.cardWidth = num.toString()
    }

    const applyOverlayOpacity = opacity => {
        const num = Number.parseFloat(opacity)
        if (!Number.isNaN(num) && num >= 0.4 && num <= 0.95) {
            htmlEl.dataset.overlayOpacity = Math.round(num * 100).toString()
            htmlEl['style'].setProperty('--admin-login-overlay-opacity', num.toString())
        }
    }

    const applySpeed = speed => { if (['slow', 'normal', 'fast'].includes(speed)) bodyEl.dataset.adminSpeed = speed }
    const applyCardSurface = surface => {
        if (!cardEl) return
        cardEl.classList.remove('admin-login-card--glass', 'admin-login-card--opaque')
        cardEl.classList.add(surface === 'opaque' ? 'admin-login-card--opaque' : 'admin-login-card--glass')
    }
    const applyCardCorners = corners => {
        if (!cardEl) return
        cardEl.classList.remove('admin-login-card--rounded', 'admin-login-card--soft')
        cardEl.classList.add(corners === 'soft' ? 'admin-login-card--soft' : 'admin-login-card--rounded')
    }

    const loadLocalSettings = () => {
        try { const raw = localStorage.getItem(STORAGE_KEY); return raw ? JSON.parse(raw) : null } catch { return null }
    }
    const saveLocalSettings = data => { try { localStorage.setItem(STORAGE_KEY, JSON.stringify(data)) } catch {} }

    const localSaved = loadLocalSettings()
    if (localSaved) {
        if (localSaved.themeMode) applyThemeMode(localSaved.themeMode)
        if (localSaved.accent) applyAccent(localSaved.accent)
        if (localSaved.background) applyBackground(localSaved.background)
    }
    loadPosters()

    const toggleBtn = document.getElementById('admin-login-appearance-toggle') || document.getElementById('btn-open-customizer')
    const drawer = document.getElementById('admin-login-appearance-drawer')
    const closeBtn = document.getElementById('admin-login-appearance-close') || document.getElementById('btn-close-customizer')
    const resetBtn = document.getElementById('admin-login-appearance-reset')

    if (toggleBtn && drawer) {
        const openDrawer = () => {
            drawer.classList.remove('is-hidden', 'hidden'); toggleBtn.setAttribute('aria-expanded', 'true'); drawer.setAttribute('aria-hidden', 'false')
        }
        const closeDrawer = () => {
            drawer.classList.add('is-hidden', 'hidden'); toggleBtn.setAttribute('aria-expanded', 'false'); drawer.setAttribute('aria-hidden', 'true')
        }
        toggleBtn.addEventListener('click', e => {
            e.preventDefault()
            const isHidden = drawer.classList.contains('is-hidden') || drawer.classList.contains('hidden')
            if (isHidden) openDrawer(); else closeDrawer()
        })
        if (closeBtn) closeBtn.addEventListener('click', closeDrawer)
        drawer.addEventListener('click', e => { if (e.target === drawer) closeDrawer() })
        document.addEventListener('keydown', e => { if (e.key === 'Escape') closeDrawer() })

        drawer.querySelectorAll('[data-set-mode], [data-mode-select]').forEach(btn => {
            btn.addEventListener('click', () => {
                const mode = btn.dataset.setMode || btn.dataset.modeSelect
                applyThemeMode(mode)
                const current = loadLocalSettings() || {}
                current.themeMode = mode
                saveLocalSettings(current)
            })
        })

        drawer.querySelectorAll('[data-set-accent], [data-accent-select]').forEach(btn => {
            btn.addEventListener('click', () => {
                const accent = btn.dataset.setAccent || btn.dataset.accentSelect
                applyAccent(accent)
                const current = loadLocalSettings() || {}
                current.accent = accent
                saveLocalSettings(current)
            })
        })

        const bgSlider = document.getElementById('bg-mode-slider')
        if (bgSlider) {
            bgSlider.addEventListener('input', function() {
                const bg = BG_KEYS[Number.parseInt(this.value, 10)] || 'moving_posters'
                applyBackground(bg)
                const current = loadLocalSettings() || {}
                current.background = bg
                saveLocalSettings(current)
            })
        }

        drawer.querySelectorAll('.perf-slider-tick[data-bg-idx], [data-set-bg]').forEach(t => {
            t.addEventListener('click', () => {
                const bg = t.dataset.setBg || BG_KEYS[Number.parseInt(t.dataset.bgIdx || '1', 10)] || 'moving_posters'
                applyBackground(bg)
                const current = loadLocalSettings() || {}
                current.background = bg
                saveLocalSettings(current)
            })
        })

        const DS_KEYS = ['off', 'low', 'medium', 'high']
        const dsSlider = document.getElementById('datasaver-slider')
        const dsAuto = document.getElementById('datasaver-auto-check')
        const dsWrap = document.getElementById('datasaver-track-wrap')
        const dsBadge = document.getElementById('datasaver-badge')
        const dsFill = document.getElementById('datasaver-track-fill')

        const updateDataSaverTrack = level => {
            const isAuto = level === 'auto'
            if (dsAuto) dsAuto.checked = isAuto
            if (dsWrap) dsWrap.classList.toggle('is-disabled', isAuto)
            const effLevel = isAuto ? getEffectiveDsLevel() : level
            const idx = Math.max(0, DS_KEYS.indexOf(effLevel))
            if (dsSlider && !isAuto) dsSlider.value = String(idx)
            if (dsFill) dsFill['style'].setProperty('width', ((idx / (DS_KEYS.length - 1)) * 100) + '%')
            drawer.querySelectorAll('.perf-slider-tick[data-ds-idx], [data-ds-key]').forEach(t => {
                const key = t.dataset.dsKey
                const active = key ? key === effLevel : Number.parseInt(t.dataset.dsIdx || '0', 10) === idx
                t.classList.toggle('active', active)
                if (active && dsBadge) {
                    dsBadge.textContent = isAuto ? (dsAuto?.closest('label')?.querySelector('.custom-checkbox-text')?.textContent.trim() || 'Auto') : (t.getAttribute('title') || t.textContent.trim())
                }
            })
        }

        const setDsLevel = lvl => {
            try {
                localStorage.setItem('data_saver_level', lvl)
                document.cookie = 'data_saver_level=' + encodeURIComponent(lvl) + '; path=/; max-age=31536000; SameSite=Lax'
            } catch {}
            updateDataSaverTrack(lvl)
            const current = loadLocalSettings() || {}
            applyBackground(current.background || 'auto')
        }

        let curDs = localStorage.getItem('data_saver_level') || 'off'
        updateDataSaverTrack(curDs)

        if (dsSlider) {
            dsSlider.addEventListener('input', function() {
                if (dsAuto) dsAuto.checked = false
                setDsLevel(DS_KEYS[Number.parseInt(this.value, 10)] || 'off')
            })
        }

        drawer.querySelectorAll('.perf-slider-tick[data-ds-idx], [data-ds-key]').forEach(t => {
            t.addEventListener('click', () => {
                if (dsAuto) dsAuto.checked = false
                const lvl = t.dataset.dsKey || DS_KEYS[Number.parseInt(t.dataset.dsIdx || '0', 10)] || 'off'
                setDsLevel(lvl)
            })
        })

        if (dsAuto) {
            dsAuto.addEventListener('change', function() {
                setDsLevel(this.checked ? 'auto' : (DS_KEYS[Number.parseInt(dsSlider ? dsSlider.value : '0', 10)] || 'off'))
            })
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', () => {
                try {
                    localStorage.removeItem(STORAGE_KEY)
                    localStorage.removeItem('data_saver_level')
                } catch {}
                window.location.reload()
            })
        }
    }

    window.addEventListener('message', event => {
        if (event.origin !== window.location.origin && window.parent === window) return
        const data = event.data
        if (!data || data.type !== 'admin_login_preview_update' || !data.config) return
        const c = data.config
        if (c.background_type) applyBackground(c.background_type)
        if (c.card_width) applyCardWidth(c.card_width)
        if (c.overlay_opacity !== undefined) applyOverlayOpacity(c.overlay_opacity)
        if (c.animation_speed) applySpeed(c.animation_speed)
        if (c.card_surface) applyCardSurface(c.card_surface)
        if (c.card_corners) applyCardCorners(c.card_corners)
        if (c.theme_mode) applyThemeMode(c.theme_mode)
        if (c.theme_accent) applyAccent(c.theme_accent)
    })

    const initNotifications = () => {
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

    const initAdminLoginForm = () => {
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

            const okText = metaConfig.swalOk || 'Tamam'
            const validationText = cardDataset.swalValidationRequired || metaConfig.swalValidationRequired || 'Lütfen kullanıcı adı/e-posta ve şifre giriniz.'
            const failedTitle = cardDataset.swalLoginFailedTitle || metaConfig.swalLoginFailedTitle || metaConfig.swalError || 'Giriş Başarısız'
            const successTitle = cardDataset.swalLoginSuccessTitle || metaConfig.swalLoginSuccessTitle || metaConfig.swalSuccess || 'Başarılı'
            const successText = cardDataset.swalLoginSuccess || metaConfig.swalLoginSuccess || 'Giriş başarılı, yönlendiriliyorsunuz...'
            const processingText = cardDataset.swalLoginProcessing || metaConfig.swalLoginProcessing || 'Giriş yapılıyor...'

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
                    const redirectUrl = (data && data.redirect) || cardDataset.redirectUrl || '/admin'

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
            } catch (err) {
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

    if (typeof window !== 'undefined') {
        window.initAdminLoginNotifications = initNotifications
        window.initAdminLoginForm = initAdminLoginForm
    }

    initNotifications()
    initAdminLoginForm()
    if (typeof document !== 'undefined' && document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            initNotifications()
            initAdminLoginForm()
        })
    }
})()

