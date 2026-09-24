(() => {
    const STORAGE_KEY = 'admin_login_appearance_v1'
    const htmlEl = document.documentElement
    const bodyEl = document.body || document.documentElement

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
    const wallEl = document.querySelector('.admin-login-wall')
    const spotlightEl = document.querySelector('.admin-login-spotlight')
    const overlayEl = document.querySelector('.admin-login-overlay')
    const cardEl = document.querySelector('.admin-login-card')
    const canvas = document.getElementById('particles-canvas')
    const ACCENTS = ['crimson', 'emerald', 'indigo', 'amber', 'cyan']

    const applyThemeMode = (mode) => {
        if (mode === 'light' || mode === 'dark') {
            htmlEl.classList.remove('dark', 'light')
            htmlEl.classList.add(mode)
            htmlEl.dataset.theme = mode
        }
    }

    const applyAccent = (accent) => {
        if (!ACCENTS.includes(accent)) return
        ACCENTS.forEach(name => htmlEl.classList.remove(`accent-${name}`))
        htmlEl.classList.add(`accent-${accent}`)
        htmlEl.dataset.themeAccent = accent
    }

    const applyBackground = (bg) => {
        bodyEl.dataset.adminBg = bg
        const showWall = (bg === 'moving_posters' || bg === 'static_posters')
        if (wallEl) wallEl.classList.toggle('hidden', !showWall)
        if (spotlightEl) spotlightEl.classList.toggle('hidden', !showWall)
        if (overlayEl) overlayEl.classList.toggle('hidden', !showWall)
        if (canvas) canvas.classList.toggle('hidden', bg !== 'stars')
    }

    const applySpeed = (speed) => {
        if (['slow', 'normal', 'fast'].includes(speed)) {
            bodyEl.dataset.adminSpeed = speed
        }
    }

    const applyCardWidth = (width) => {
        const num = Number.parseInt(width, 10)
        if (num >= 360 && num <= 640) {
            htmlEl.dataset.cardWidth = num.toString()
        }
    }

    const applyOverlayOpacity = (opacity) => {
        const num = Number.parseFloat(opacity)
        if (!Number.isNaN(num) && num >= 0.4 && num <= 0.95) {
            htmlEl.dataset.overlayOpacity = Math.round(num * 100).toString()
        }
    }

    const applyCardSurface = (surface) => {
        if (!cardEl) return
        cardEl.classList.remove('admin-login-card--glass', 'admin-login-card--opaque')
        cardEl.classList.add(surface === 'opaque' ? 'admin-login-card--opaque' : 'admin-login-card--glass')
    }

    const applyCardCorners = (corners) => {
        if (!cardEl) return
        cardEl.classList.remove('admin-login-card--rounded', 'admin-login-card--soft')
        cardEl.classList.add(corners === 'soft' ? 'admin-login-card--soft' : 'admin-login-card--rounded')
    }

    if (htmlEl.dataset.cardWidth) applyCardWidth(htmlEl.dataset.cardWidth)
    if (htmlEl.dataset.overlayOpacity) applyOverlayOpacity(htmlEl.dataset.overlayOpacity)

    const loadLocalSettings = () => {
        try {
            const raw = localStorage.getItem(STORAGE_KEY)
            return raw ? JSON.parse(raw) : null
        } catch {
            return null
        }
    }

    const saveLocalSettings = (data) => {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(data))
        } catch {}
    }

    const localSaved = loadLocalSettings()
    if (localSaved && typeof localSaved === 'object') {
        if (localSaved.themeMode) applyThemeMode(localSaved.themeMode)
        if (localSaved.accent) applyAccent(localSaved.accent)
        if (localSaved.background) applyBackground(localSaved.background)
    }

    const toggleBtn = document.getElementById('admin-login-appearance-toggle')
    const drawer = document.getElementById('admin-login-appearance-drawer')
    const closeBtn = document.getElementById('admin-login-appearance-close')
    const resetBtn = document.getElementById('admin-login-appearance-reset')

    if (toggleBtn && drawer) {
        toggleBtn.addEventListener('click', (e) => {
            e.preventDefault()
            const isHidden = drawer.classList.contains('hidden')
            drawer.classList.toggle('hidden', !isHidden)
            toggleBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false')
        })

        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                drawer.classList.add('hidden')
                toggleBtn.setAttribute('aria-expanded', 'false')
            })
        }

        drawer.querySelectorAll('[data-set-mode]').forEach(btn => {
            btn.addEventListener('click', () => {
                const mode = btn.dataset.setMode
                applyThemeMode(mode)
                const current = loadLocalSettings() || {}
                current.themeMode = mode
                saveLocalSettings(current)
            })
        })

        drawer.querySelectorAll('[data-set-accent]').forEach(btn => {
            btn.addEventListener('click', () => {
                const accent = btn.dataset.setAccent
                applyAccent(accent)
                const current = loadLocalSettings() || {}
                current.accent = accent
                saveLocalSettings(current)
            })
        })

        drawer.querySelectorAll('[data-set-bg]').forEach(btn => {
            btn.addEventListener('click', () => {
                const bg = btn.dataset.setBg
                applyBackground(bg)
                const current = loadLocalSettings() || {}
                current.background = bg
                saveLocalSettings(current)
            })
        })

        if (resetBtn) {
            resetBtn.addEventListener('click', () => {
                try {
                    localStorage.removeItem(STORAGE_KEY)
                } catch {}
                window.location.reload()
            })
        }

        document.addEventListener('click', (e) => {
            if (!drawer.classList.contains('hidden') && !drawer.contains(e.target) && !toggleBtn.contains(e.target)) {
                drawer.classList.add('hidden')
                toggleBtn.setAttribute('aria-expanded', 'false')
            }
        })
    }

    window.addEventListener('message', (event) => {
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

    document.addEventListener('visibilitychange', () => {
        bodyEl.classList.toggle('admin-login-motion-paused', document.hidden)
    })

    if (canvas instanceof HTMLCanvasElement) {
        const context = canvas.getContext('2d')
        if (context !== null) {
            let width = window.innerWidth
            let height = window.innerHeight
            let animationFrame = 0
            let isDocumentVisible = !document.hidden
            const motionQuery = window.matchMedia?.('(prefers-reduced-motion: reduce)')
            const hasReducedMotion = () => motionQuery?.matches === true

            const resizeCanvas = () => {
                const pixelRatio = Math.min(window.devicePixelRatio || 1, 2)
                width = window.innerWidth
                height = window.innerHeight
                canvas.width = Math.floor(width * pixelRatio)
                canvas.height = Math.floor(height * pixelRatio)
                context.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0)
            }

            resizeCanvas()
            window.addEventListener('resize', resizeCanvas)

            const particles = []
            const count = Math.min(Math.floor(width * height / 15000), 65)

            for (let i = 0; i < count; i += 1) {
                particles.push({
                    x: Math.random() * width,
                    y: Math.random() * height,
                    velocityX: (Math.random() - 0.5) * 0.6,
                    velocityY: (Math.random() - 0.5) * 0.6,
                    radius: Math.random() * 2 + 1,
                    alpha: Math.random() * 0.5 + 0.2
                })
            }

            const resolveColor = () => getComputedStyle(document.documentElement).getPropertyValue('--brand-primary').trim() || '#eb1536'

            const draw = () => {
                context.clearRect(0, 0, width, height)
                const color = resolveColor()

                particles.forEach((p, idx) => {
                    if (!hasReducedMotion()) {
                        p.x += p.velocityX
                        p.y += p.velocityY
                    }
                    if (p.x < 0) p.x = width
                    if (p.x > width) p.x = 0
                    if (p.y < 0) p.y = height
                    if (p.y > height) p.y = 0

                    context.beginPath()
                    context.arc(p.x, p.y, p.radius, 0, Math.PI * 2)
                    context.fillStyle = color
                    context.globalAlpha = p.alpha
                    context.fill()
                    context.globalAlpha = 1

                    particles.slice(idx + 1).forEach(other => {
                        const dx = p.x - other.x
                        const dy = p.y - other.y
                        const dist = Math.sqrt(dx * dx + dy * dy)
                        if (dist < 120) {
                            context.beginPath()
                            context.moveTo(p.x, p.y)
                            context.lineTo(other.x, other.y)
                            context.strokeStyle = color
                            context.globalAlpha = 0.15 * (1 - dist / 120)
                            context.lineWidth = 0.6
                            context.stroke()
                            context.globalAlpha = 1
                        }
                    })
                })
            }

            const animate = () => {
                draw()
                if (isDocumentVisible && !hasReducedMotion()) {
                    animationFrame = window.requestAnimationFrame(animate)
                }
            }

            const refresh = () => {
                window.cancelAnimationFrame(animationFrame)
                if (isDocumentVisible && !hasReducedMotion()) {
                    animationFrame = window.requestAnimationFrame(animate)
                } else {
                    draw()
                }
            }

            document.addEventListener('visibilitychange', () => {
                isDocumentVisible = !document.hidden
                refresh()
            })
            motionQuery?.addEventListener?.('change', refresh)
            refresh()
        }
    }
})()
