<?php

declare(strict_types=1);

namespace App\Plugins\PageBuilderPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\PageBuilderPlugin\Controllers\AdminCustomPageController;
use App\Plugins\PageBuilderPlugin\Controllers\CustomPageWebController;
use App\Plugins\PageBuilderPlugin\Services\CustomPageRenderer;

class PageBuilderPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.page_builder.name');
    }

    public function getSlug(): string
    {
        return 'page_builder';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.page_builder.author');
    }

    public function getDescription(): string
    {
        return __('plugins.page_builder.description');
    }

    public function register(Container $container): void
    {
        (new PageBuilderPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        (new PageBuilderPluginServiceProvider())->boot($container);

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

        $router->get('/admin/custom-pages', [AdminCustomPageController::class, 'index']);
        $router->get('/admin/custom-pages/add', [AdminCustomPageController::class, 'add']);
        $router->post('/admin/custom-pages', [AdminCustomPageController::class, 'store']);
        $router->get('/admin/custom-pages/edit/{id}', [AdminCustomPageController::class, 'edit']);
        $router->post('/admin/custom-pages/update/{id}', [AdminCustomPageController::class, 'update']);
        $router->post('/admin/custom-pages/delete/{id}', [AdminCustomPageController::class, 'destroy']);
        $router->post('/admin/custom-pages/bulk', [AdminCustomPageController::class, 'bulkAction']);

        $router->get('/pages/{slug}', [CustomPageWebController::class, 'show']);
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
