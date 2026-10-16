<?php

declare(strict_types=1);

namespace App\Plugins\MyAnimeListPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\MyAnimeListPlugin\Components\MyAnimeListProfileSidebarComponent;
use App\Plugins\MyAnimeListPlugin\Components\MyAnimeListProfileTabComponent;
use App\Plugins\MyAnimeListPlugin\Controllers\AdminMalController;
use App\Plugins\MyAnimeListPlugin\Controllers\MalApiController;
use App\Plugins\MyAnimeListPlugin\Services\MalApiClient;
use App\View\SlotRegistry;

class MyAnimeListPlugin
{
    private static bool $attached = true;

    public function getName(): string
    {
        return __('plugins.mal.name');
    }

    public function getSlug(): string
    {
        return 'myanimelist';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.mal.author');
    }

    public function getDescription(): string
    {
        return __('plugins.mal.description');
    }

    public function register(Container $container): void
    {
        (new MyAnimeListPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        (new MyAnimeListPluginServiceProvider())->boot($container);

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

        $router->get('/admin/plugins/mal', [AdminMalController::class, 'index']);
        $router->post('/admin/plugins/mal', [AdminMalController::class, 'update']);

        $router->get('/api/v1/mal/profile/{id}', [MalApiController::class, 'show']);
        $router->post('/api/v1/mal/link', [MalApiController::class, 'link']);
        $router->post('/api/v1/mal/sync', [MalApiController::class, 'sync']);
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
