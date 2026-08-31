<?php

declare(strict_types=1);

namespace App\Plugins\WarningSystemPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\PluginInterface;
use App\Plugins\WarningSystemPlugin\Controllers\AdminWarningController;
use App\Plugins\WarningSystemPlugin\Controllers\WarningApiController;

class WarningSystemPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.warning_system.name');
    }

    public function getSlug(): string
    {
        return 'warning_system';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.warning_system.author');
    }

    public function getDescription(): string
    {
        return __('plugins.warning_system.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(AdminWarningController::class, function () use ($container) {
            $em = $container->has(\App\Application\Contracts\EntityStoreInterface::class)
                ? $container->get(\App\Application\Contracts\EntityStoreInterface::class)
                : null;
            return new AdminWarningController($em);
        });
        $container->singleton(WarningApiController::class, function () use ($container) {
            $em = $container->has(\App\Application\Contracts\EntityStoreInterface::class)
                ? $container->get(\App\Application\Contracts\EntityStoreInterface::class)
                : null;
            return new WarningApiController($em);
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

        $router->get('/admin/warnings', [AdminWarningController::class, 'index']);
        $router->post('/admin/warnings/reasons', [AdminWarningController::class, 'storeReason']);
        $router->get('/admin/warnings/reasons/edit/{id}', [AdminWarningController::class, 'editReason']);
        $router->post('/admin/warnings/reasons/update/{id}', [AdminWarningController::class, 'updateReason']);
        $router->post('/admin/warnings/reasons/delete/{id}', [AdminWarningController::class, 'destroyReason']);

        $router->get('/api/v1/warnings/reasons', [WarningApiController::class, 'reasons']);
        $router->get('/api/v1/warnings/user/{id}', [WarningApiController::class, 'userWarnings']);
        $router->post('/api/v1/warnings/issue', [WarningApiController::class, 'issue']);
        $router->post('/api/v1/warnings/revoke/{id}', [WarningApiController::class, 'revoke']);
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
