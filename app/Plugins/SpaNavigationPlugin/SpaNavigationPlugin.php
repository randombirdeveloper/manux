<?php

declare(strict_types=1);

namespace App\Plugins\SpaNavigationPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\SpaNavigationPlugin\Controllers\AdminSpaNavigationController;
use App\Settings\SettingsSchemaManager;
use App\View\Theme\ThemeHookEngine;

class SpaNavigationPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.spa_navigation.name');
    }

    public function getSlug(): string
    {
        return 'spa_navigation';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.spa_navigation.author');
    }

    public function getDescription(): string
    {
        return __('plugins.spa_navigation.description');
    }

    public function register(Container $container): void
    {
        (new SpaNavigationPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        (new SpaNavigationPluginServiceProvider())->boot($container);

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

        $router->get('/admin/plugins/spa-navigation', [AdminSpaNavigationController::class, 'index']);
        $router->post('/admin/plugins/spa-navigation', [AdminSpaNavigationController::class, 'update']);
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
