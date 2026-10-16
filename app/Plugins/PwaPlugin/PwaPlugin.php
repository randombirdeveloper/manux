<?php

declare(strict_types=1);

namespace App\Plugins\PwaPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\PwaPlugin\Controllers\PwaApiController;
use App\Plugins\PwaPlugin\Services\CacheVersionManager;
use App\Plugins\PwaPlugin\Services\OfflineSyncService;

final class PwaPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.pwa.name');
    }

    public function getSlug(): string
    {
        return 'pwa';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.pwa.author');
    }

    public function getDescription(): string
    {
        return __('plugins.pwa.description');
    }

    public function register(Container $container): void
    {
        (new PwaPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        (new PwaPluginServiceProvider())->boot($container);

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

        $router->get('/api/v1/pwa/cache-manifest', [PwaApiController::class, 'cacheManifest']);
        $router->post('/api/v1/pwa/sync', [PwaApiController::class, 'sync']);
        $router->get('/api/v1/pwa/storage-stats', [PwaApiController::class, 'storageStats']);
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
    }

    public function detach(): void
    {
        self::$attached = false;
        \App\Core\View\ViewRegistry::getDefaultInstance()->unregisterPlugin('pwa');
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
