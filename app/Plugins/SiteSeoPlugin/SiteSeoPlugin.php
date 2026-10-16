<?php

declare(strict_types=1);

namespace App\Plugins\SiteSeoPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\SiteSeoPlugin\Controllers\AdminSiteSeoController;
use App\Plugins\SiteSeoPlugin\Services\SiteSeoService;
use App\View\Theme\ThemeHookEngine;

class SiteSeoPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.site_seo.name');
    }

    public function getSlug(): string
    {
        return 'site_seo';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.site_seo.author');
    }

    public function getDescription(): string
    {
        return __('plugins.site_seo.description');
    }

    public function register(Container $container): void
    {
        (new SiteSeoPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        (new SiteSeoPluginServiceProvider())->boot($container);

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

        $router->get('/admin/plugins/site-seo', [AdminSiteSeoController::class, 'index']);
        $router->post('/admin/plugins/site-seo', [AdminSiteSeoController::class, 'update']);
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
        return (new SiteSeoPluginServiceProvider())->migrations();
    }
}
