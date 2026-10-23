import { AdminLoginDataSaver } from './AdminLoginDataSaver.js'

export class AdminLoginAppearance {
    static STORAGE_KEY = 'admin_login_appearance_v1'
    static ACCENTS = ['crimson', 'emerald', 'indigo', 'amber', 'cyan']
    static MODES = ['dark', 'light', 'midnight', 'ocean']
    static BG_KEYS = ['auto', 'moving_posters', 'static_posters', 'solid']

    constructor() {
        if (typeof document === 'undefined') return
        this.htmlEl = document.documentElement
        this.bodyEl = document.body || document.documentElement
        this.wallEl = document.getElementById('anime-bg-wall') || document.querySelector('.admin-login-wall')
        this.spotlightEl = document.querySelector('.admin-login-spotlight')
        this.overlayEl = document.querySelector('.admin-login-overlay')
        this.cardEl = document.querySelector('.admin-login-card')
        this.starsCanvas = document.getElementById('particles-canvas')
    }

    init() {
        if (typeof document === 'undefined') return
        this.htmlEl = document.documentElement
        this.bodyEl = document.body || document.documentElement
        this.wallEl = document.getElementById('anime-bg-wall') || document.querySelector('.admin-login-wall')
        this.spotlightEl = document.querySelector('.admin-login-spotlight')
        this.overlayEl = document.querySelector('.admin-login-overlay')
        this.cardEl = document.querySelector('.admin-login-card')
        this.starsCanvas = document.getElementById('particles-canvas')

        const localSaved = this.loadLocalSettings()
        if (localSaved) {
            if (localSaved.themeMode) this.applyThemeMode(localSaved.themeMode)
            if (localSaved.accent) this.applyAccent(localSaved.accent)
            if (localSaved.background) this.applyBackground(localSaved.background)
        }
        this.loadPosters()
        this.initDrawer()
        this.initPostMessageListener()
    }

    loadLocalSettings() {
        try {
            if (typeof localStorage === 'undefined') return null
            const raw = localStorage.getItem(AdminLoginAppearance.STORAGE_KEY)
            return raw ? JSON.parse(raw) : null
        } catch {
            return null
        }
    }

    saveLocalSettings(data) {
        try {
            if (typeof localStorage !== 'undefined') {
                localStorage.setItem(AdminLoginAppearance.STORAGE_KEY, JSON.stringify(data))
            }
        } catch {}
    }

    loadPosters() {
        if (!this.bodyEl) return
        const eff = this.bodyEl.dataset.adminBg
        if (eff === 'solid' || eff === 'stars') return
        document.querySelectorAll('img.poster-lazy:not([data-cycle="2"])[data-src]').forEach(img => {
            img.src = img.dataset.src
            img.removeAttribute('data-src')
        })
        const loadSecond = () => {
            if (typeof document === 'undefined') return
            document.querySelectorAll('img.poster-lazy[data-cycle="2"][data-src]').forEach(img => {
                img.src = img.dataset.src
                img.removeAttribute('data-src')
            })
        }
        if (typeof window !== 'undefined' && 'requestIdleCallback' in window) {
            window.requestIdleCallback(loadSecond, { timeout: 1500 })
        } else if (typeof window !== 'undefined') {
            window.setTimeout(loadSecond, 200)
        }
    }

    applyThemeMode(mode) {
        if (!AdminLoginAppearance.MODES.includes(mode) || !this.htmlEl || !this.bodyEl) return
        this.htmlEl.classList.remove('dark', 'light', 'midnight', 'ocean', 'mode-dark', 'mode-light', 'mode-midnight', 'mode-ocean')
        this.bodyEl.classList.remove('dark', 'light', 'midnight', 'ocean', 'mode-dark', 'mode-light', 'mode-midnight', 'mode-ocean')
        this.htmlEl.classList.add(mode === 'light' ? 'light' : 'dark', 'mode-' + mode)
        this.bodyEl.classList.add(mode === 'light' ? 'light' : 'dark', 'mode-' + mode)
        this.htmlEl.dataset.theme = mode
        document.querySelectorAll('[data-set-mode], [data-mode-select]').forEach(b => {
            b.classList.toggle('active', (b.dataset.setMode || b.dataset.modeSelect) === mode)
        })
    }

    applyAccent(accent) {
        if (!AdminLoginAppearance.ACCENTS.includes(accent) || !this.htmlEl) return
        AdminLoginAppearance.ACCENTS.forEach(name => this.htmlEl.classList.remove(`accent-${name}`))
        this.htmlEl.classList.add(`accent-${accent}`)
        this.htmlEl.dataset.themeAccent = accent
        document.querySelectorAll('[data-set-accent], [data-accent-select]').forEach(b => {
            b.classList.toggle('active', (b.dataset.setAccent || b.dataset.accentSelect) === accent)
        })
    }

    getEffectiveBgMode(userMode) {
        const ds = AdminLoginDataSaver.getEffectiveLevel()
        if (ds === 'high') return 'solid'
        if (userMode === 'auto') {
            if (ds === 'medium') return 'solid'
            if (ds === 'low') return 'static_posters'
            return 'moving_posters'
        }
        return userMode === 'scrolling' ? 'moving_posters' : (userMode === 'static' ? 'static_posters' : userMode)
    }

    applyBackground(bg) {
        const eff = this.getEffectiveBgMode(bg)
        if (this.bodyEl) this.bodyEl.dataset.adminBg = eff
        const showWall = (eff === 'moving_posters' || eff === 'static_posters')
        if (this.wallEl) {
            this.wallEl.classList.toggle('hidden', !showWall)
            this.wallEl.classList.toggle('is-hidden', !showWall)
        }
        if (this.spotlightEl) {
            this.spotlightEl.classList.toggle('hidden', !showWall)
            this.spotlightEl.classList.toggle('is-hidden', !showWall)
        }
        if (this.overlayEl) {
            this.overlayEl.classList.toggle('hidden', !showWall)
            this.overlayEl.classList.toggle('is-hidden', !showWall)
        }
        if (this.starsCanvas) {
            this.starsCanvas.classList.toggle('hidden', eff !== 'stars')
            this.starsCanvas.classList.toggle('is-hidden', eff !== 'stars')
        }
        if (showWall) this.loadPosters()

        const normalizedBg = bg === 'scrolling' ? 'moving_posters' : (bg === 'static' ? 'static_posters' : bg)
        const idx = Math.max(0, AdminLoginAppearance.BG_KEYS.indexOf(normalizedBg))
        const slider = document.getElementById('bg-mode-slider')
        const fill = document.getElementById('bg-mode-track-fill')
        const badge = document.getElementById('bg-mode-badge')
        if (slider) slider.value = String(idx)
        if (fill) fill['style'].setProperty('width', ((idx / (AdminLoginAppearance.BG_KEYS.length - 1)) * 100) + '%')
        document.querySelectorAll('.perf-slider-tick[data-bg-idx], [data-set-bg]').forEach(t => {
            const key = t.dataset.setBg || t.dataset.bgKey
            const active = key ? key === normalizedBg : Number.parseInt(t.dataset.bgIdx || '0', 10) === idx
            t.classList.toggle('active', active)
            if (active && badge) badge.textContent = t.title || t.textContent.trim()
        })
    }

    applyCardWidth(width) {
        const num = Number.parseInt(width, 10)
        if (num >= 360 && num <= 640 && this.htmlEl) this.htmlEl.dataset.cardWidth = num.toString()
    }

    applyOverlayOpacity(opacity) {
        const num = Number.parseFloat(opacity)
        if (!Number.isNaN(num) && num >= 0.4 && num <= 0.95 && this.htmlEl) {
            this.htmlEl.dataset.overlayOpacity = Math.round(num * 100).toString()
            this.htmlEl['style'].setProperty('--admin-login-overlay-opacity', num.toString())
        }
    }

    applySpeed(speed) {
        if (['slow', 'normal', 'fast'].includes(speed) && this.bodyEl) this.bodyEl.dataset.adminSpeed = speed
    }

    applyCardSurface(surface) {
        if (!this.cardEl) return
        this.cardEl.classList.remove('admin-login-card--glass', 'admin-login-card--opaque')
        this.cardEl.classList.add(surface === 'opaque' ? 'admin-login-card--opaque' : 'admin-login-card--glass')
    }

    applyCardCorners(corners) {
        if (!this.cardEl) return
        this.cardEl.classList.remove('admin-login-card--rounded', 'admin-login-card--soft')
        this.cardEl.classList.add(corners === 'soft' ? 'admin-login-card--soft' : 'admin-login-card--rounded')
    }

    initDrawer() {
        const toggleBtn = document.getElementById('admin-login-appearance-toggle') || document.getElementById('btn-open-customizer')
        const drawer = document.getElementById('admin-login-appearance-drawer')
        const closeBtn = document.getElementById('admin-login-appearance-close') || document.getElementById('btn-close-customizer')
        const resetBtn = document.getElementById('admin-login-appearance-reset')

        if (!toggleBtn || !drawer) return

        const openDrawer = () => {
            drawer.classList.remove('is-hidden', 'hidden')
            toggleBtn.setAttribute('aria-expanded', 'true')
            drawer.setAttribute('aria-hidden', 'false')
        }
        const closeDrawer = () => {
            drawer.classList.add('is-hidden', 'hidden')
            toggleBtn.setAttribute('aria-expanded', 'false')
            drawer.setAttribute('aria-hidden', 'true')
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
                this.applyThemeMode(mode)
                const current = this.loadLocalSettings() || {}
                current.themeMode = mode
                this.saveLocalSettings(current)
            })
        })

        drawer.querySelectorAll('[data-set-accent], [data-accent-select]').forEach(btn => {
            btn.addEventListener('click', () => {
                const accent = btn.dataset.setAccent || btn.dataset.accentSelect
                this.applyAccent(accent)
                const current = this.loadLocalSettings() || {}
                current.accent = accent
                this.saveLocalSettings(current)
            })
        })

        const bgSlider = document.getElementById('bg-mode-slider')
        if (bgSlider) {
            bgSlider.addEventListener('input', () => {
                const bg = AdminLoginAppearance.BG_KEYS[Number.parseInt(bgSlider.value, 10)] || 'moving_posters'
                this.applyBackground(bg)
                const current = this.loadLocalSettings() || {}
                current.background = bg
                this.saveLocalSettings(current)
            })
        }

        drawer.querySelectorAll('.perf-slider-tick[data-bg-idx], [data-set-bg]').forEach(t => {
            t.addEventListener('click', () => {
                const bg = t.dataset.setBg || AdminLoginAppearance.BG_KEYS[Number.parseInt(t.dataset.bgIdx || '1', 10)] || 'moving_posters'
                this.applyBackground(bg)
                const current = this.loadLocalSettings() || {}
                current.background = bg
                this.saveLocalSettings(current)
            })
        })

        AdminLoginDataSaver.init(drawer, () => {
            const current = this.loadLocalSettings() || {}
            this.applyBackground(current.background || 'auto')
        })

        if (resetBtn) {
            resetBtn.addEventListener('click', () => {
                try {
                    if (typeof localStorage !== 'undefined') {
                        localStorage.removeItem(AdminLoginAppearance.STORAGE_KEY)
                        localStorage.removeItem('data_saver_level')
                    }
                } catch {}
                if (typeof window !== 'undefined') window.location.reload()
            })
        }
    }

    initPostMessageListener() {
        if (typeof window === 'undefined') return
        window.addEventListener('message', event => {
            if (event.origin !== window.location.origin && window.parent === window) return
            const data = event.data
            if (!data || data.type !== 'admin_login_preview_update' || !data.config) return
            const c = data.config
            if (c.background_type) this.applyBackground(c.background_type)
            if (c.card_width) this.applyCardWidth(c.card_width)
            if (c.overlay_opacity !== undefined) this.applyOverlayOpacity(c.overlay_opacity)
            if (c.animation_speed) this.applySpeed(c.animation_speed)
            if (c.card_surface) this.applyCardSurface(c.card_surface)
            if (c.card_corners) this.applyCardCorners(c.card_corners)
            if (c.theme_mode) this.applyThemeMode(c.theme_mode)
            if (c.theme_accent) this.applyAccent(c.theme_accent)
        })
    }
}
