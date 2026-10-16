<?php

declare(strict_types=1);

namespace App\Plugins\RealtimeLiveStreamPlugin;

use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Core\Container;
use App\Http\Controllers\Api\V1\RealtimeStreamApiController;
use App\Http\Router;
use App\Infrastructure\Services\DefaultRealtimeStreamProvider;

class RealtimeLiveStreamPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.realtime_stream.name');
    }

    public function getSlug(): string
    {
        return 'realtime_stream';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.realtime_stream.author');
    }

    public function getDescription(): string
    {
        return __('plugins.realtime_stream.description');
    }

    public function register(Container $container): void
    {
        (new RealtimeLiveStreamPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        (new RealtimeLiveStreamPluginServiceProvider())->boot($container);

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

        $router->post('/api/v1/realtime/typing', [RealtimeStreamApiController::class, 'typing'], [\App\Http\Middlewares\ApiAuthMiddleware::class]);
        $router->get('/api/v1/realtime/events/{channel}', [RealtimeStreamApiController::class, 'events']);
        $router->get('/api/v1/realtime/stream/{channel}', [RealtimeStreamApiController::class, 'stream']);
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
        return [];
    }
}
