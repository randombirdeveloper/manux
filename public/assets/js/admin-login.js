(() => {
    const countdown = document.getElementById('countdown-text')
    const countdownUrl = document.body.dataset.countdownUrl || ''
    const countdownTemplate = document.body.dataset.countdownTemplate || ''
    let countdownSeconds = Number.parseInt(document.body.dataset.countdownSeconds || '0', 10)

    if (countdown && countdownUrl && countdownSeconds > 0) {
        const timer = window.setInterval(() => {
            countdownSeconds -= 1
            countdown.textContent = countdownTemplate.replace(':seconds', countdownSeconds.toString())

            if (countdownSeconds <= 0) {
                window.clearInterval(timer)
                window.location.assign(countdownUrl)
            }
        }, 1000)
    }

    const canvas = document.getElementById('particles-canvas')

    if (!(canvas instanceof HTMLCanvasElement)) {
        return
    }

    const context = canvas.getContext('2d')

    if (context === null) {
        return
    }

    let width = window.innerWidth
    let height = window.innerHeight
    canvas.width = width
    canvas.height = height

    window.addEventListener('resize', () => {
        width = window.innerWidth
        height = window.innerHeight
        canvas.width = width
        canvas.height = height
    })

    const particles = []
    const count = Math.min(Math.floor(width * height / 15000), 65)

    for (let index = 0; index < count; index += 1) {
        particles.push({
            x: Math.random() * width,
            y: Math.random() * height,
            velocityX: (Math.random() - 0.5) * 0.6,
            velocityY: (Math.random() - 0.5) * 0.6,
            radius: Math.random() * 2 + 1,
            alpha: Math.random() * 0.5 + 0.2
        })
    }

    const resolveBrandColor = () => getComputedStyle(document.documentElement).getPropertyValue('--brand-primary').trim() || '#eb1536'

    const animate = () => {
        context.clearRect(0, 0, width, height)
        const color = resolveBrandColor()

        particles.forEach((particle, index) => {
            particle.x += particle.velocityX
            particle.y += particle.velocityY

            if (particle.x < 0) particle.x = width
            if (particle.x > width) particle.x = 0
            if (particle.y < 0) particle.y = height
            if (particle.y > height) particle.y = 0

            context.beginPath()
            context.arc(particle.x, particle.y, particle.radius, 0, Math.PI * 2)
            context.fillStyle = color
            context.globalAlpha = particle.alpha
            context.fill()
            context.globalAlpha = 1

            particles.slice(index + 1).forEach(otherParticle => {
                const deltaX = particle.x - otherParticle.x
                const deltaY = particle.y - otherParticle.y
                const distance = Math.sqrt(deltaX * deltaX + deltaY * deltaY)

                if (distance >= 120) {
                    return
                }

                context.beginPath()
                context.moveTo(particle.x, particle.y)
                context.lineTo(otherParticle.x, otherParticle.y)
                context.strokeStyle = color
                context.globalAlpha = 0.15 * (1 - distance / 120)
                context.lineWidth = 0.6
                context.stroke()
                context.globalAlpha = 1
            })
        })

        window.requestAnimationFrame(animate)
    }

    animate()
})()
