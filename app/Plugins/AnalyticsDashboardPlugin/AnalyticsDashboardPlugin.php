<?php

declare(strict_types=1);

namespace App\Plugins\AnalyticsDashboardPlugin;

use App\Application\Contracts\SearchQueryRecorderInterface;
use App\Core\Container;
use App\Database\Connection;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Plugins\AnalyticsDashboardPlugin\Contracts\AnalyticsQueryPortInterface;
use App\Plugins\AnalyticsDashboardPlugin\Contracts\SearchQueryLogRepositoryInterface;
use App\Plugins\AnalyticsDashboardPlugin\Controllers\AdminAnalyticsController;
use App\Plugins\AnalyticsDashboardPlugin\Infrastructure\DatabaseAnalyticsQueryPort;
use App\Plugins\AnalyticsDashboardPlugin\Infrastructure\DatabaseSearchQueryLogRepository;
use App\Plugins\AnalyticsDashboardPlugin\Services\AnalyticsDashboardService;
use App\Plugins\AnalyticsDashboardPlugin\Services\SearchQueryRecorder;
use App\Plugins\PluginInterface;

final class AnalyticsDashboardPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.analytics_dashboard.name');
    }

    public function getSlug(): string
    {
        return 'analytics_dashboard';
    }

    public function getVersion(): string
    {
        return '2.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.analytics_dashboard.author');
    }

    public function getDescription(): string
    {
        return __('plugins.analytics_dashboard.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(AnalyticsQueryPortInterface::class, function () use ($container) {
            return new DatabaseAnalyticsQueryPort($container->get(Connection::class));
        });
        $container->singleton(SearchQueryLogRepositoryInterface::class, function () {
            return new DatabaseSearchQueryLogRepository();
        });
        $container->singleton(SearchQueryRecorderInterface::class, function () use ($container) {
            return new SearchQueryRecorder($container->get(SearchQueryLogRepositoryInterface::class));
        });
        $container->singleton(AnalyticsDashboardService::class, function () use ($container) {
            return new AnalyticsDashboardService($container->get(AnalyticsQueryPortInterface::class));
        });
        $container->singleton(AdminAnalyticsController::class, function () use ($container) {
            return new AdminAnalyticsController(
                $container->get(AnalyticsDashboardService::class),
                $container->get(AdminResponder::class),
                $container->get(Translator::class)
            );
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;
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
