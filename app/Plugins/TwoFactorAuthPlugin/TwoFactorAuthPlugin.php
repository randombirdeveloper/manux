<?php

declare(strict_types=1);

namespace App\Plugins\TwoFactorAuthPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\PluginInterface;
use App\Plugins\TwoFactorAuthPlugin\Controllers\TwoFactorAuthController;
use App\Plugins\TwoFactorAuthPlugin\Services\TwoFactorAuthService;

class TwoFactorAuthPlugin implements PluginInterface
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
        $container->singleton(TwoFactorAuthService::class, function () use ($container) {
            $repo = $container->has(\App\Modules\IdentityAccess\Domain\Repository\TwoFactorAuthRepositoryInterface::class)
                ? $container->get(\App\Modules\IdentityAccess\Domain\Repository\TwoFactorAuthRepositoryInterface::class)
                : null;
            return new TwoFactorAuthService($repo);
        });

        $container->singleton(TwoFactorAuthController::class, function () use ($container) {
            return new TwoFactorAuthController(null, null, $container->get(TwoFactorAuthService::class));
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

        $router->get('/2fa/setup', [TwoFactorAuthController::class, 'showSetup']);
        $router->post('/2fa/verify', [TwoFactorAuthController::class, 'verifyAndEnable']);
        $router->post('/2fa/disable', [TwoFactorAuthController::class, 'disable']);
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
        return [
            \App\Plugins\TwoFactorAuthPlugin\Migrations\CreateUserTwoFactorAuthTable::class,
        ];
    }
}
