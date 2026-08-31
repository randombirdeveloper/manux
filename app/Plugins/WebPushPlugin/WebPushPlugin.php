<?php

declare(strict_types=1);

namespace App\Plugins\WebPushPlugin;

use App\Application\Contracts\WebPushManagerInterface;
use App\Core\Container;
use App\Http\Controllers\Api\V1\WebPushApiController;
use App\Http\Router;
use App\Infrastructure\Services\DefaultWebPushManager;
use App\Plugins\PluginInterface;

class WebPushPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.web_push.name');
    }

    public function getSlug(): string
    {
        return 'web_push';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.web_push.author');
    }

    public function getDescription(): string
    {
        return __('plugins.web_push.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(WebPushManagerInterface::class, DefaultWebPushManager::class);
        $container->singleton(WebPushApiController::class, function () {
            return new WebPushApiController();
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

        $router->get('/manifest.json', [WebPushApiController::class, 'manifest']);
        $router->get('/sw.js', [WebPushApiController::class, 'serviceWorker']);
        $router->get('/api/v1/push/key', [WebPushApiController::class, 'key']);
        $router->post('/api/v1/push/subscribe', [WebPushApiController::class, 'subscribe']);
        $router->post('/api/v1/push/unsubscribe', [WebPushApiController::class, 'unsubscribe']);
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
