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
use App\Plugins\PluginInterface;
use App\View\SlotRegistry;

class MyAnimeListPlugin implements PluginInterface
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
        $container->singleton(MalApiClient::class, function () {
            return new MalApiClient();
        });
        $container->singleton(AdminMalController::class, function () {
            return new AdminMalController();
        });
        $container->singleton(MalApiController::class, function () {
            return new MalApiController();
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        SlotRegistry::register('profile.sidebar', MyAnimeListProfileSidebarComponent::class);
        SlotRegistry::register('profile.tabs', MyAnimeListProfileTabComponent::class);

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
