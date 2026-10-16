<?php

declare(strict_types=1);

namespace App\Plugins\SiteSeoPlugin;

use Framework\Contracts\Extension\MigrationContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class SiteSeoPluginServiceProvider implements FeatureProviderInterface, MigrationContributorInterface
{
    public function migrations(): array
    {
        return [
            \App\Plugins\SiteSeoPlugin\Migrations\CreateSiteSeoSettingsTable::class,
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('site_seo', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\SiteSeoPlugin\Services\SiteSeoService::class, function () use ($context) {
            $conn = $context->has(\App\Database\Connection::class) ? $context->get(\App\Database\Connection::class) : null;
            return new \App\Plugins\SiteSeoPlugin\Services\SiteSeoService($conn);
        });

        $context->singleton(\App\Plugins\SiteSeoPlugin\Controllers\AdminSiteSeoController::class, function () use ($context) {
            return new \App\Plugins\SiteSeoPlugin\Controllers\AdminSiteSeoController(null, null, $context->get(\App\Plugins\SiteSeoPlugin\Services\SiteSeoService::class));
        });
    }

    public function boot(RuntimeContext $context): void
    {
        SiteSeoPlugin::setAttached(true);

        $service = $context->has(\App\Plugins\SiteSeoPlugin\Services\SiteSeoService::class)
            ? $context->get(\App\Plugins\SiteSeoPlugin\Services\SiteSeoService::class)
            : new \App\Plugins\SiteSeoPlugin\Services\SiteSeoService();

        \App\View\Theme\ThemeHookEngine::getInstance()->addHook('site_head_meta', function (string $page = 'global') use ($service): string {
            if (!SiteSeoPlugin::isAttached()) {
                return '';
            }
            return $service->renderHeadMeta($page);
        });
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('SiteSeoPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'site_seo'));

        $apiFile = \App\Core\Path::plugin('SiteSeoPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'site_seo'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('SiteSeoPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('site_seo', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('SiteSeoPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('site_seo', 'plugin.site_seo', $viewDir, [
  0 => 'admin/plugins/site_seo',
])];
        }

        return [];
    }
}
