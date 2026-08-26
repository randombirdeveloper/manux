<?php
use App\Form\FormBuilder;
use App\View\ThemeManager;

$themeManager = new ThemeManager();
$headPartial = $themeManager->resolveTemplate('admin/partials/head');
$customizerPartial = $themeManager->resolveTemplate('admin/partials/theme-customizer');

$loginForm = FormBuilder::create(route('admin.login.post'), 'POST')
    ->setSubmitLabel(__('admin.login.submit'))
    ->setSubmitClass('w-full bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm py-3.5 px-4 rounded-xl flex items-center justify-center gap-2 transition-all shadow-lg shadow-brand-600/30 cursor-pointer')
    ->text('username', [
        'label' => __('admin.login.username_or_email'),
        'placeholder' => 'admin@example.com',
        'required' => true,
        'icon' => 'fa-user',
    ])
    ->password('password', [
        'label' => __('admin.login.password'),
        'placeholder' => '••••••••',
        'required' => true,
        'icon' => 'fa-lock',
    ])
    ->checkbox('remember', [
        'label' => __('admin.login.remember'),
    ]);
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($_SESSION['locale'] ?? 'tr') ?>" class="dark">
<head>
    <?php if (file_exists($headPartial)) include $headPartial; ?>
</head>
<body class="bg-dark-bg text-dark-text font-outfit antialiased min-h-screen flex items-center justify-center p-4 relative overflow-hidden">

    <canvas id="particles-canvas" class="fixed inset-0 pointer-events-none z-0"></canvas>

    <div class="w-full max-w-md space-y-8 relative z-10">
        <div class="text-center space-y-3">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-brand-600 border border-brand-600/40 text-white text-3xl shadow-xl shadow-brand-600/30">
                <i class="fa-solid fa-fire"></i>
            </div>
            <h1 class="text-3xl font-black text-white tracking-wider uppercase m-0">MANUX</h1>
        </div>

        <div class="bg-dark-surface/90 backdrop-blur-xl border border-dark-border rounded-2xl p-8 shadow-2xl shadow-black/80 space-y-6">
            <?php if (!empty($error)): ?>
                <div data-swal-type="error" data-swal-title="<?= htmlspecialchars(__('messages.error') ?? 'Hata') ?>" data-swal-text="<?= htmlspecialchars($error) ?>" class="hidden"></div>
            <?php endif; ?>

            <?= $loginForm->render() ?>
        </div>

        <p class="text-center text-xs text-dark-muted">
            &copy; <?= date('Y') ?> <?= defined('APP_NAME') ? APP_NAME : 'Manux' ?> — <?= __('admin.login.footer') ?>
        </p>
    </div>

    <?php if (file_exists($customizerPartial)) include $customizerPartial; ?>

    <script src="<?= url('/assets/js/admin.js') ?>" defer></script>

    <script>
        (function() {
            const canvas = document.getElementById('particles-canvas');
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            let width = canvas.width = window.innerWidth;
            let height = canvas.height = window.innerHeight;

            window.addEventListener('resize', function() {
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

            function getBrandColor() {
                const color = getComputedStyle(document.documentElement).getPropertyValue('--brand-primary').trim();
                return color || '#eb1536';
            }

            function animate() {
                ctx.clearRect(0, 0, width, height);
                const brandColor = getBrandColor();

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
                    ctx.fillStyle = brandColor;
                    ctx.globalAlpha = p.alpha;
                    ctx.fill();
                    ctx.globalAlpha = 1.0;

                    for (let j = i + 1; j < particles.length; j++) {
                        const p2 = particles[j];
                        const dx = p.x - p2.x;
                        const dy = p.y - p2.y;
                        const dist = Math.sqrt(dx * dx + dy * dy);
                        if (dist < 120) {
                            ctx.beginPath();
                            ctx.moveTo(p.x, p.y);
                            ctx.lineTo(p2.x, p2.y);
                            ctx.strokeStyle = brandColor;
                            ctx.globalAlpha = 0.15 * (1 - dist / 120);
                            ctx.lineWidth = 0.6;
                            ctx.stroke();
                            ctx.globalAlpha = 1.0;
                        }
                    }
                }
                requestAnimationFrame(animate);
            }
            animate();
        })();
    </script>
</body>
</html>
