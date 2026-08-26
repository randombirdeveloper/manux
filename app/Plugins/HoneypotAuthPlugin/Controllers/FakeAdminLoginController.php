<?php

declare(strict_types=1);

namespace App\Plugins\HoneypotAuthPlugin\Controllers;

use App\Database\Connection;
use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\View\TemplateEngine;
use PDO;

class FakeAdminLoginController
{
    private Connection $connection;
    private TemplateEngine $view;

    public function __construct(?Connection $connection = null, ?TemplateEngine $view = null)
    {
        $this->connection = $connection ?? new Connection();
        $this->view = $view ?? new TemplateEngine();
    }

    public function showLogin(Psr7Request $request): Psr7Response
    {
        $actionUrl = $request->getUri()?->getPath() ?? '/admin/login';
        
        $loginForm = FormBuilder::create($actionUrl, 'POST')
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

        $html = $this->renderView($loginForm->render(), null);
        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function handleLoginAttempt(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody() ?? [];
        $username = trim((string)($body['username'] ?? ''));
        $password = (string)($body['password'] ?? '');

        $serverParams = $request->getServerParams();
        $ip = $serverParams['REMOTE_ADDR'] ?? $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $userAgent = $request->getHeaderLine('User-Agent');

        // Log the honeypot attempt in database
        if ($username !== '' || $password !== '') {
            $this->logAttempt($username, $password, $ip, $userAgent);
        }

        $actionUrl = $request->getUri()?->getPath() ?? '/admin/login';

        $loginForm = FormBuilder::create($actionUrl, 'POST')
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

        $errorMsg = __('messages.invalid_credentials');
        $html = $this->renderView($loginForm->render(), $errorMsg);

        return new Psr7Response(401, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    private function logAttempt(string $username, string $password, string $ip, string $userAgent): void
    {
        try {
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->prepare("INSERT INTO honeypot_login_attempts (username_attempted, password_attempted, ip_address, user_agent, created_at) VALUES (:u, :p, :ip, :ua, :ca)");
            $stmt->execute([
                'u' => $username,
                'p' => $password,
                'ip' => $ip,
                'ua' => $userAgent,
                'ca' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
            // Ignore database logging errors to avoid breaking fake login response
        }
    }

    private function renderView(string $formHtml, ?string $errorMsg = null): string
    {
        $errorHtml = $errorMsg ? "
        <div class='p-4 bg-rose-500/15 border border-rose-500/30 rounded-xl text-rose-400 text-xs font-semibold flex items-center gap-3'>
            <i class='fa-solid fa-circle-exclamation text-base flex-shrink-0'></i>
            <span>" . htmlspecialchars($errorMsg) . "</span>
        </div>" : '';

        $title = __('admin.login.title');
        $footer = __('admin.login.footer');
        $appName = defined('APP_NAME') ? APP_NAME : 'Manux';
        $year = date('Y');

        return <<<HTML
<!DOCTYPE html>
<html lang="tr" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$title}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { outfit: ['Outfit', 'sans-serif'] },
                    colors: {
                        brand: { 600: '#eb1536', 700: '#be123c' },
                        dark: { bg: '#040507', surface: '#0a0b0e', border: '#181a22', muted: '#94a3b8' }
                    }
                }
            }
        }
    </script>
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
            {$errorHtml}
            {$formHtml}
        </div>

        <p class="text-center text-xs text-dark-muted">
            &copy; {$year} {$appName} — {$footer}
        </p>
    </div>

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

            function animate() {
                ctx.clearRect(0, 0, width, height);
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
                    ctx.fillStyle = 'rgba(235, 21, 54, ' + p.alpha + ')';
                    ctx.fill();

                    for (let j = i + 1; j < particles.length; j++) {
                        const p2 = particles[j];
                        const dx = p.x - p2.x;
                        const dy = p.y - p2.y;
                        const dist = Math.sqrt(dx * dx + dy * dy);
                        if (dist < 120) {
                            ctx.beginPath();
                            ctx.moveTo(p.x, p.y);
                            ctx.lineTo(p2.x, p2.y);
                            ctx.strokeStyle = 'rgba(235, 21, 54, ' + (0.15 * (1 - dist / 120)) + ')';
                            ctx.lineWidth = 0.6;
                            ctx.stroke();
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
HTML;
    }
}
