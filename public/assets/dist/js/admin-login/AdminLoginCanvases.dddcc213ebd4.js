class Petal {
    constructor() {
        this.reset()
    }

    reset() {
        const sakuraCanvas = typeof document !== 'undefined' ? document.getElementById('sakura-canvas') : null
        const w = sakuraCanvas ? sakuraCanvas.width : (typeof window !== 'undefined' ? window.innerWidth : 800)
        const h = sakuraCanvas ? sakuraCanvas.height : (typeof window !== 'undefined' ? window.innerHeight : 600)
        this.x = Math.random() * w
        this.y = -20
        this.size = Math.random() * 8 + 6
        this.speedX = Math.random() * 1.5 - 0.5
        this.speedY = Math.random() * 1.2 + 0.8
        this.angle = Math.random() * 360
        this.spin = Math.random() * 1.5 - 0.75
        this.opacity = Math.random() * 0.4 + 0.2
    }

    update() {
        const sakuraCanvas = typeof document !== 'undefined' ? document.getElementById('sakura-canvas') : null
        const w = sakuraCanvas ? sakuraCanvas.width : (typeof window !== 'undefined' ? window.innerWidth : 800)
        const h = sakuraCanvas ? sakuraCanvas.height : (typeof window !== 'undefined' ? window.innerHeight : 600)
        this.x += this.speedX + Math.sin((this.angle * Math.PI) / 180) * 0.5
        this.y += this.speedY
        this.angle += this.spin
        if (this.y > h + 20 || this.x > w + 20 || this.x < -20) {
            this.reset()
        }
    }

    draw(ctx) {
        ctx.save()
        ctx.translate(this.x, this.y)
        ctx.rotate((this.angle * Math.PI) / 180)
        ctx.fillStyle = `rgba(244, 114, 182, ${this.opacity})`
        ctx.beginPath()
        ctx.moveTo(0, 0)
        ctx.bezierCurveTo(this.size / 2, -this.size / 2, this.size, 0, 0, this.size * 1.3)
        ctx.bezierCurveTo(-this.size, 0, -this.size / 2, -this.size / 2, 0, 0)
        ctx.fill()
        ctx.restore()
    }
}

export class AdminLoginCanvases {
    constructor() {
        if (typeof document === 'undefined') return
        this.starsCanvas = document.getElementById('particles-canvas')
        this.sakuraCanvas = document.getElementById('sakura-canvas')
        this.starsCtx = this.starsCanvas instanceof HTMLCanvasElement ? this.starsCanvas.getContext('2d') : null
        this.sakuraCtx = this.sakuraCanvas instanceof HTMLCanvasElement ? this.sakuraCanvas.getContext('2d') : null
        this.stars = []
        this.petals = []
        this.animFrameId = null
        this.sakuraActive = true
        try {
            if (typeof localStorage !== 'undefined') {
                this.sakuraActive = localStorage.getItem('admin_login_sakura') !== 'false'
            }
        } catch {}

        if (typeof window !== 'undefined' && (window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches ?? false)) {
            this.sakuraActive = false
        }

        this.init()
    }

    init() {
        if (typeof window === 'undefined') return
        this.resize()
        window.addEventListener('resize', () => this.resize(), { passive: true })

        if (this.starsCtx && this.starsCanvas) {
            const count = window.innerWidth < 640 ? 35 : 70
            this.stars = Array.from({ length: count }, () => ({
                x: Math.random() * this.starsCanvas.width,
                y: Math.random() * this.starsCanvas.height,
                r: Math.random() * 1.5 + 0.5,
                alpha: Math.random() * 0.8 + 0.2,
                speed: Math.random() * 0.02 + 0.005,
                direction: Math.random() > 0.5 ? 1 : -1
            }))
        }

        if (this.sakuraCtx && this.sakuraCanvas) {
            const count = window.innerWidth < 640 ? 15 : 30
            this.petals = Array.from({ length: count }, () => {
                const p = new Petal()
                p.y = Math.random() * this.sakuraCanvas.height
                return p
            })
        }

        this.startAnimation()

        document.addEventListener('visibilitychange', () => {
            const body = document.body || document.documentElement
            body.classList.toggle('admin-login-motion-paused', document.hidden)
            if (document.hidden) {
                this.stopAnimation()
            } else {
                this.startAnimation()
            }
        })

        const sakuraBtn = document.getElementById('btn-sakura-toggle')
        if (sakuraBtn) {
            sakuraBtn.classList.toggle('active', this.sakuraActive)
            sakuraBtn.addEventListener('click', e => {
                e.preventDefault()
                this.sakuraActive = !this.sakuraActive
                try {
                    if (typeof localStorage !== 'undefined') {
                        localStorage.setItem('admin_login_sakura', this.sakuraActive ? 'true' : 'false')
                    }
                } catch {}
                sakuraBtn.classList.toggle('active', this.sakuraActive)
                if (this.sakuraActive) {
                    this.startAnimation()
                } else if (this.sakuraCtx && this.sakuraCanvas) {
                    this.sakuraCtx.clearRect(0, 0, this.sakuraCanvas.width, this.sakuraCanvas.height)
                }
            })
        }
    }

    resize() {
        if (typeof window === 'undefined') return
        const w = window.innerWidth
        const h = window.innerHeight
        if (this.starsCanvas) {
            this.starsCanvas.width = w
            this.starsCanvas.height = h
        }
        if (this.sakuraCanvas) {
            this.sakuraCanvas.width = w
            this.sakuraCanvas.height = h
        }
    }

    render() {
        if (typeof document !== 'undefined' && document.hidden) {
            this.animFrameId = null
            return
        }

        if (this.starsCtx && this.starsCanvas && !this.starsCanvas.classList.contains('hidden') && !this.starsCanvas.classList.contains('is-hidden')) {
            this.starsCtx.clearRect(0, 0, this.starsCanvas.width, this.starsCanvas.height)
            this.stars.forEach(s => {
                s.alpha += s.speed * s.direction
                if (s.alpha > 0.95) {
                    s.alpha = 0.95
                    s.direction = -1
                } else if (s.alpha < 0.15) {
                    s.alpha = 0.15
                    s.direction = 1
                }
                this.starsCtx.fillStyle = `rgba(255, 255, 255, ${s.alpha})`
                this.starsCtx.beginPath()
                this.starsCtx.arc(s.x, s.y, s.r, 0, Math.PI * 2)
                this.starsCtx.fill()
            })
        }

        if (this.sakuraActive && this.sakuraCtx && this.sakuraCanvas) {
            this.sakuraCtx.clearRect(0, 0, this.sakuraCanvas.width, this.sakuraCanvas.height)
            this.petals.forEach(p => {
                p.update()
                p.draw(this.sakuraCtx)
            })
        }

        if (typeof window !== 'undefined') {
            this.animFrameId = window.requestAnimationFrame(() => this.render())
        }
    }

    startAnimation() {
        if (typeof window === 'undefined' || typeof document === 'undefined') return
        if (!document.hidden && this.animFrameId === null) {
            this.animFrameId = window.requestAnimationFrame(() => this.render())
        }
    }

    stopAnimation() {
        if (typeof window !== 'undefined' && this.animFrameId !== null) {
            window.cancelAnimationFrame(this.animFrameId)
            this.animFrameId = null
        }
        if (this.starsCtx && this.starsCanvas) {
            this.starsCtx.clearRect(0, 0, this.starsCanvas.width, this.starsCanvas.height)
        }
        if (this.sakuraCtx && this.sakuraCanvas) {
            this.sakuraCtx.clearRect(0, 0, this.sakuraCanvas.width, this.sakuraCanvas.height)
        }
    }
}
