<?php

declare(strict_types=1);

namespace App\Plugins\AnalyticsDashboardPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;
use App\Domain\Enums\AdminNavGroup;
use App\Navigation\AdminNavItem;
use App\Navigation\AdminNavigationRegistry;
use App\Domain\Enums\SystemCapability;
use Framework\Contracts\Extension\MenuContributorInterface;

final class AnalyticsDashboardPluginServiceProvider implements FeatureProviderInterface, MenuContributorInterface
{
    public function menuItems(): iterable
    {
        return [
            new AdminNavItem(
                key: 'analytics',
                routeName: 'admin.analytics',
                labelKey: 'admin.analytics.title',
                iconClass: 'fa-chart-column',
                group: AdminNavGroup::SYSTEM,
                order: 25,
                permission: SystemCapability::LOGS->value,
                extensionNamespace: 'analytics_dashboard',
                parentKey: 'system_tools_group',
            ),
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('analytics_dashboard', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\AnalyticsDashboardPlugin\Contracts\AnalyticsQueryPortInterface::class, function () use ($context) {
            return new \App\Plugins\AnalyticsDashboardPlugin\Infrastructure\DatabaseAnalyticsQueryPort($context->get(\App\Database\Connection::class));
        });
        $context->singleton(\App\Plugins\AnalyticsDashboardPlugin\Contracts\SearchQueryLogRepositoryInterface::class, function () {
            return new \App\Plugins\AnalyticsDashboardPlugin\Infrastructure\DatabaseSearchQueryLogRepository();
        });
        $context->singleton(\App\Application\Contracts\SearchQueryRecorderInterface::class, function () use ($context) {
            return new \App\Plugins\AnalyticsDashboardPlugin\Services\SearchQueryRecorder($context->get(\App\Plugins\AnalyticsDashboardPlugin\Contracts\SearchQueryLogRepositoryInterface::class));
        });
        $context->singleton(\App\Plugins\AnalyticsDashboardPlugin\Services\AnalyticsDashboardService::class, function () use ($context) {
            return new \App\Plugins\AnalyticsDashboardPlugin\Services\AnalyticsDashboardService($context->get(\App\Plugins\AnalyticsDashboardPlugin\Contracts\AnalyticsQueryPortInterface::class));
        });
        $context->singleton(\App\Plugins\AnalyticsDashboardPlugin\Controllers\AdminAnalyticsController::class, function () use ($context) {
            return new \App\Plugins\AnalyticsDashboardPlugin\Controllers\AdminAnalyticsController(
                $context->get(\App\Plugins\AnalyticsDashboardPlugin\Services\AnalyticsDashboardService::class),
                $context->get(\App\Http\Responders\AdminResponder::class),
                $context->get(\App\I18n\Translator::class)
            );
        });
    }

    public function boot(RuntimeContext $context): void
    {
        AnalyticsDashboardPlugin::setAttached(true);
        foreach ($this->menuItems() as $item) {
            AdminNavigationRegistry::getDefaultInstance()->register($item);
        }
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('AnalyticsDashboardPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'analytics_dashboard'));

        $apiFile = \App\Core\Path::plugin('AnalyticsDashboardPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'analytics_dashboard'));

        return $definitions;
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'analytics_dashboard',
            \App\Core\Path::plugin('AnalyticsDashboardPlugin', 'Resources/lang')
        );
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = \App\Core\Path::plugin('AnalyticsDashboardPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('analytics_dashboard', 'plugin.analytics_dashboard', $viewDir, [
  0 => 'admin/analytics/index',
])];
        }

        return [];
    }
}
