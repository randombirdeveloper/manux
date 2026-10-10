<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\BlogPlugin\Migrations\AddAiGeneratedColumnToBlogRevisionsMigration;
use App\Plugins\BlogPlugin\Migrations\AddIsAnonymousColumnToBlogCommentsMigration;
use App\Plugins\BlogPlugin\Migrations\CreateBlogTablesMigration;
use App\Plugins\ConfigurablePluginInterface;
use App\Plugins\PluginInterface;

class BlogPlugin implements PluginInterface, ConfigurablePluginInterface
{
    public function getName(): string
    {
        return __('plugins.blog.name');
    }

    public function getSlug(): string
    {
        return 'blog';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.blog.author');
    }

    public function getDescription(): string
    {
        return __('plugins.blog.description');
    }

    public function getSettingsRouteName(): string
    {
        return 'admin.blog.settings';
    }

    public function register(Container $container): void
    {
        BlogRegistrar::registerServices($container);
    }

    public function attach(?Container $container = null): void
    {
        $this->boot($container ?? (function_exists('app') ? app() : Container::getInstance()));
    }

    public function boot(Container $container): void
    {
        if (BlogRegistrar::isAttached()) {
            if ($container->has(Router::class)) {
                $this->registerRoutes($container->get(Router::class));
            }
            return;
        }

        BlogRegistrar::bootServices($container);

        if ($container->has(Router::class)) {
            $this->registerRoutes($container->get(Router::class));
        }
    }

    public function registerRoutes(Router $router): void
    {
        if (!BlogRegistrar::isAttached()) {
            return;
        }

        $webRoutes = (new BlogPluginServiceProvider())->routes();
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
        BlogRegistrar::detachServices();
    }

    public static function isAttached(): bool
    {
        return BlogRegistrar::isAttached();
    }

    public function getMigrations(): array
    {
        return [
            CreateBlogTablesMigration::class,
            AddAiGeneratedColumnToBlogRevisionsMigration::class,
            AddIsAnonymousColumnToBlogCommentsMigration::class,
        ];
    }
}
