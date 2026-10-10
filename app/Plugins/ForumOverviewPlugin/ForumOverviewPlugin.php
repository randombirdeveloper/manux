<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\ConfigurablePluginInterface;
use App\Plugins\ForumOverviewPlugin\Controllers\AdminForumOverviewController;
use App\Plugins\ForumOverviewPlugin\Controllers\ForumOverviewPublicController;
use App\Plugins\ForumOverviewPlugin\Migrations\CreateForumOverviewSettingsTable;
use App\Plugins\PluginInterface;

class ForumOverviewPlugin implements PluginInterface, ConfigurablePluginInterface
{
    public function getName(): string
    {
        return __('plugins.forum_overview.name');
    }

    public function getSlug(): string
    {
        return 'forum_overview';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.forum_overview.author');
    }

    public function getDescription(): string
    {
        return __('plugins.forum_overview.description');
    }

    public function getSettingsRouteName(): string
    {
        return 'admin.plugins.forum_overview';
    }

    public function register(Container $container): void
    {
        ForumOverviewRegistrar::registerServices($container);
    }

    public function attach(?Container $container = null): void
    {
        $this->boot($container ?? (function_exists('app') ? app() : Container::getInstance()));
    }

    public function boot(Container $container): void
    {
        if (ForumOverviewRegistrar::isAttached()) {
            if ($container->has(Router::class)) {
                $this->registerRoutes($container->get(Router::class));
            }
            return;
        }

        ForumOverviewRegistrar::bootServices($container);

        if ($container->has(Router::class)) {
            $router = $container->get(Router::class);
            $this->registerRoutes($router);
        }
    }

    public function registerRoutes(Router $router): void
    {
        if (!ForumOverviewRegistrar::isAttached()) {
            return;
        }

        $router->get('/admin/plugins/forum-overview', [AdminForumOverviewController::class, 'index']);
        $router->post('/admin/plugins/forum-overview', [AdminForumOverviewController::class, 'update']);
        $router->delete('/admin/plugins/forum-overview/settings', [AdminForumOverviewController::class, 'reset']);
        $router->get('/overview/fragment', [ForumOverviewPublicController::class, 'fragment']);
    }

    public function detach(): void
    {
        ForumOverviewRegistrar::detachServices();
    }

    public static function isAttached(): bool
    {
        return ForumOverviewRegistrar::isAttached();
    }

    public function getMigrations(): array
    {
        return [
            CreateForumOverviewSettingsTable::class,
        ];
    }
}
