<?php

declare(strict_types=1);

namespace App\Plugins\TwoFactorAuthPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\TwoFactorAuthPlugin\Controllers\TwoFactorAuthController;
use App\Plugins\TwoFactorAuthPlugin\Services\TwoFactorAuthService;

class TwoFactorAuthPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.two_factor.name');
    }

    public function getSlug(): string
    {
        return 'two_factor_auth';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.two_factor.author');
    }

    public function getDescription(): string
    {
        return __('plugins.two_factor.description');
    }

    public function register(Container $container): void
    {
        (new TwoFactorAuthPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        (new TwoFactorAuthPluginServiceProvider())->boot($container);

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

        $router->get('/2fa/setup', [TwoFactorAuthController::class, 'showSetup']);
        $router->post('/2fa/verify', [TwoFactorAuthController::class, 'verifyAndEnable']);
        $router->post('/2fa/disable', [TwoFactorAuthController::class, 'disable']);
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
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
        return (new TwoFactorAuthPluginServiceProvider())->migrations();
    }
}
