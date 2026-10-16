<?php

declare(strict_types=1);

namespace App\Plugins\SeasonHubPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;

final class SeasonHubPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('season_hub', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\SeasonHubPlugin\Services\SeasonHubService::class, function () {
            return new \App\Plugins\SeasonHubPlugin\Services\SeasonHubService();
        });

        $context->singleton(\App\Plugins\SeasonHubPlugin\Services\ScheduleExportService::class, function () {
            return new \App\Plugins\SeasonHubPlugin\Services\ScheduleExportService();
        });

        $context->singleton(\App\Plugins\SeasonHubPlugin\Controllers\SeasonHubApiController::class, function () use ($context) {
            return new \App\Plugins\SeasonHubPlugin\Controllers\SeasonHubApiController(
                $context->get(\App\Plugins\SeasonHubPlugin\Services\SeasonHubService::class),
                $context->get(\App\Plugins\SeasonHubPlugin\Services\ScheduleExportService::class)
            );
        });
    }

    public function boot(RuntimeContext $context): void
    {
        SeasonHubPlugin::setAttached(true);
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('SeasonHubPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'season_hub'));

        $apiFile = \App\Core\Path::plugin('SeasonHubPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'season_hub'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('SeasonHubPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('season_hub', $locale, $group, [], $file);
                }
            }
        }

        return $sources;
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        return [];
    }
}
