<?php

declare(strict_types=1);

namespace App\Plugins\DirectMessagePlugin;

use App\Core\Container;
use App\Http\Controllers\Api\V1\DmChatApiController;
use App\Http\Router;
use App\View\Theme\ThemeHookEngine;

class DirectMessagePlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.direct_message.name');
    }

    public function getSlug(): string
    {
        return 'direct_message';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.direct_message.author');
    }

    public function getDescription(): string
    {
        return __('plugins.direct_message.description');
    }

    public function register(Container $container): void
    {
        (new DirectMessagePluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        (new DirectMessagePluginServiceProvider())->boot($container);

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

        $router->get('/api/v1/dm/recipients', [DmChatApiController::class, 'recipients'], [\App\Http\Middlewares\ApiAuthMiddleware::class]);
        $router->get('/api/v1/dm/conversations', [DmChatApiController::class, 'conversations']);
        $router->get('/api/v1/dm/messages/{id}', [DmChatApiController::class, 'messages']);
        $router->post('/api/v1/dm/send', [DmChatApiController::class, 'send'], [\App\Http\Middlewares\ApiAuthMiddleware::class]);
        $router->post('/api/v1/dm/read/{id}', [DmChatApiController::class, 'read'], [\App\Http\Middlewares\ApiAuthMiddleware::class]);
        $router->post('/api/v1/dm/delete/{id}', [DmChatApiController::class, 'delete'], [\App\Http\Middlewares\ApiAuthMiddleware::class]);
        $router->post('/api/v1/dm/typing/{id}', [DmChatApiController::class, 'typing'], [\App\Http\Middlewares\ApiAuthMiddleware::class]);
        $router->post('/api/v1/dm/seen/{id}', [DmChatApiController::class, 'seen'], [\App\Http\Middlewares\ApiAuthMiddleware::class]);
        $router->get('/api/v1/dm/status/{id}', [DmChatApiController::class, 'status'], [\App\Http\Middlewares\ApiAuthMiddleware::class]);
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
