<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\ConfigurablePluginInterface;
use App\Plugins\MediaLibraryPlugin\Migrations\CreateMediaLibraryTablesMigration;
use App\Plugins\MediaLibraryPlugin\Migrations\SeedMediaLibraryPermissionsMigration;
use App\Plugins\PluginInterface;
use App\View\Theme\StyleLoader;

class MediaLibraryPlugin implements PluginInterface, ConfigurablePluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('media.nav.media');
    }

    public function getSlug(): string
    {
        return 'media-library';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return 'Manux';
    }

    public function getDescription(): string
    {
        return __('media.nav.media');
    }

    public function getSettingsRouteName(): string
    {
        return 'admin.media.providers';
    }

    public function register(Container $container): void
    {
        (new MediaLibraryPluginServiceProvider())->register($container);
    }

    public function attach(?Container $container = null): void
    {
        self::$attached = false;
        $this->boot($container ?? (function_exists('app') ? app() : Container::getInstance()));
    }

    public function boot(Container $container): void
    {
        if (self::$attached) {
            if ($container->has(Router::class)) {
                $this->registerRoutes($container->get(Router::class));
            }
            return;
        }

        self::$attached = true;

        if (class_exists(\App\Security\PermissionRegistry::class)) {
            \App\Security\PermissionRegistry::getInstance()->registerEnum(MediaLibraryPermission::class, 'media_library');
        }

        StyleLoader::getInstance()
            ->register('media_library_css', '/themes/default/assets/css/media-library.css', 'css')
            ->register('tier_editor_css', '/themes/default/assets/css/tier-editor.css', 'css')
            ->register('tier_editor_js', '/themes/default/assets/js/tier-editor.js', 'js')
            ->register('media_library_js', '/themes/default/assets/js/media-library.js', 'js');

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

        $webRoutes = (new MediaLibraryPluginServiceProvider())->routes();
        foreach ($webRoutes as $def) {
            $methods = $def->getMethods();
            $path = $def->getPath() ?? (($def->getPrefixSlug() ?? '') . ($def->getSlug() ?? ''));
            if ($path === '') {
                continue;
            }
            $callback = $def->getCallback();
            $middlewares = $def->getMiddlewares();

            foreach ($methods as $method) {
                $methodLower = strtolower($method);
                if (method_exists($router, $methodLower)) {
                    $router->$methodLower($path, $callback, $middlewares);
                }
            }
        }
    }

    public function detach(): void
    {
        self::$attached = false;
        if (class_exists(\App\Security\PermissionRegistry::class)) {
            \App\Security\PermissionRegistry::getInstance()->unregisterOwner('media_library');
        }
    }

    public static function isAttached(): bool
    {
        return self::$attached;
    }

    public function getMigrations(): array
    {
        return [
            CreateMediaLibraryTablesMigration::class,
            SeedMediaLibraryPermissionsMigration::class,
        ];
    }
}
