<?php

declare(strict_types=1);

namespace App\Plugins\AntiSpamPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\AntiSpamPlugin\Controllers\AdminAntiSpamController;
use App\Plugins\AntiSpamPlugin\Controllers\CaptchaApiController;
use App\Plugins\AntiSpamPlugin\Services\AbuseFingerprintDetector;
use App\Plugins\AntiSpamPlugin\Services\Gd2CaptchaGenerator;
use App\Plugins\AntiSpamPlugin\Services\RateLimitGuard;
use App\Plugins\PluginInterface;

class AntiSpamPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.anti_spam.name');
    }

    public function getSlug(): string
    {
        return 'anti_spam';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.anti_spam.author');
    }

    public function getDescription(): string
    {
        return __('plugins.anti_spam.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(Gd2CaptchaGenerator::class, function () {
            return new Gd2CaptchaGenerator();
        });
        $container->singleton(RateLimitGuard::class, function () {
            return new RateLimitGuard();
        });
        $container->singleton(AbuseFingerprintDetector::class, function () {
            return new AbuseFingerprintDetector();
        });
        $container->singleton(AdminAntiSpamController::class, function () {
            return new AdminAntiSpamController();
        });
        $container->singleton(CaptchaApiController::class, function () {
            return new CaptchaApiController();
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        if ($container->has(Router::class)) {
            $router = $container->get(Router::class);
            $this->registerRoutes($router);
        }
    }

    public function registerRoutes(Router $router): void
    {
        if (!self::$attached) {
            return;
        }

        $router->get('/admin/antispam', [AdminAntiSpamController::class, 'index']);
        $router->post('/admin/antispam', [AdminAntiSpamController::class, 'update']);

        $router->get('/api/v1/captcha/generate', [CaptchaApiController::class, 'generate']);
        $router->post('/api/v1/captcha/verify', [CaptchaApiController::class, 'verify']);
    }

    public function detach(): void
    {
        self::$attached = false;
    }

    public static function isAttached(): bool
    {
        return self::$attached;
    }

    public function getMigrations(): array
    {
        return [];
    }
}
