<?php

declare(strict_types=1);

namespace App\Plugins\UserBlockPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\UserBlockPlugin\Controllers\AdminBlockSettingsController;
use App\Plugins\UserBlockPlugin\Controllers\UserBlockApiController;
use App\Plugins\UserBlockPlugin\Services\UserBlockManager;

class UserBlockPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.user_block.name');
    }

    public function getSlug(): string
    {
        return 'user_block';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.user_block.author');
    }

    public function getDescription(): string
    {
        return __('plugins.user_block.description');
    }

    public function register(Container $container): void
    {
        (new UserBlockPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        (new UserBlockPluginServiceProvider())->boot($container);

        if ($container->has(Router::class)) {
            $router = $container->get(Router::class);
            $this->registerRoutes($router);
        }
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
    }

    public function registerRoutes(Router $router): void
    {
        if (!self::$attached) {
            return;
        }

        $router->get('/admin/blocks/settings', [AdminBlockSettingsController::class, 'index']);
        $router->post('/admin/blocks/settings', [AdminBlockSettingsController::class, 'update']);

        $router->get('/api/v1/user-blocks', [UserBlockApiController::class, 'list']);
        $router->post('/api/v1/user-blocks', [UserBlockApiController::class, 'block']);
        $router->delete('/api/v1/user-blocks/{id}', [UserBlockApiController::class, 'unblock']);

        $router->get('/api/v1/blocks', [UserBlockApiController::class, 'list']);
        $router->post('/api/v1/blocks/block', [UserBlockApiController::class, 'block']);
        $router->post('/api/v1/blocks/unblock/{id}', [UserBlockApiController::class, 'unblock']);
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
