<?php

declare(strict_types=1);

namespace App\Plugins\SeasonHubPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\PluginInterface;
use App\Plugins\SeasonHubPlugin\Controllers\SeasonHubApiController;
use App\Plugins\SeasonHubPlugin\Services\ScheduleExportService;
use App\Plugins\SeasonHubPlugin\Services\SeasonHubService;

final class SeasonHubPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.season_hub.name');
    }

    public function getSlug(): string
    {
        return 'season_hub';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.season_hub.author');
    }

    public function getDescription(): string
    {
        return __('plugins.season_hub.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(SeasonHubService::class, function () {
            return new SeasonHubService();
        });

        $container->singleton(ScheduleExportService::class, function () {
            return new ScheduleExportService();
        });

        $container->singleton(SeasonHubApiController::class, function () use ($container) {
            return new SeasonHubApiController(
                $container->get(SeasonHubService::class),
                $container->get(ScheduleExportService::class)
            );
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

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

        $router->get('/api/v1/season-hub/current', [SeasonHubApiController::class, 'current']);
        $router->get('/api/v1/season-hub/schedule', [SeasonHubApiController::class, 'schedule']);
        $router->get('/api/v1/season-hub/calendar.ics', [SeasonHubApiController::class, 'calendarIcs']);
        $router->post('/api/v1/season-hub/watchlist', [SeasonHubApiController::class, 'updateWatchlist']);
        $router->get('/api/v1/season-hub/watchlist', [SeasonHubApiController::class, 'getWatchlist']);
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
