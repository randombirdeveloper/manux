<?php

declare(strict_types=1);

namespace App\Plugins\PwaPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\PluginInterface;
use App\Plugins\PwaPlugin\Controllers\PwaApiController;
use App\Plugins\PwaPlugin\Services\CacheVersionManager;
use App\Plugins\PwaPlugin\Services\OfflineSyncService;

final class PwaPlugin implements PluginInterface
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
        $container->singleton(OfflineSyncService::class, function () {
            return new OfflineSyncService();
        });

        $container->singleton(CacheVersionManager::class, function () {
            return new CacheVersionManager();
        });

        $container->singleton(PwaApiController::class, function () use ($container) {
            return new PwaApiController(
                $container->get(OfflineSyncService::class),
                $container->get(CacheVersionManager::class)
            );
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;
        $registry = \App\Core\View\ViewRegistry::getDefaultInstance();
        $registry->registerSlot(new \App\Core\View\ViewSlotContribution('head', 'pwa', static function (): string {
            return \App\Core\FileLoader::capture('plugin.pwa.views.fragments.head');
        }));
        $registry->registerSlot(new \App\Core\View\ViewSlotContribution('scripts', 'pwa', static function (): string {
            return \App\Core\FileLoader::capture('plugin.pwa.views.fragments.scripts');
        }));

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
