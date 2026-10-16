<?php

declare(strict_types=1);

namespace App\Plugins\SpaNavigationPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class SpaNavigationPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('spa_navigation', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\SpaNavigationPlugin\Controllers\AdminSpaNavigationController::class, function () {
            return new \App\Plugins\SpaNavigationPlugin\Controllers\AdminSpaNavigationController();
        });
    }

    public function boot(RuntimeContext $context): void
    {
        SpaNavigationPlugin::setAttached(true);

        \App\View\Theme\ThemeHookEngine::getInstance()->addHook('spa_scripts', function () use ($context): string {
            if (!SpaNavigationPlugin::isAttached()) {
                return '';
            }
            if ($context->has(\Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface::class) && !extension_active('spa_navigation')) {
                return '';
            }

            $settings = new \App\Settings\SettingsSchemaManager();
            if (!(bool)$settings->getSetting('spa_navigation_enabled', true)) {
                return '';
            }

            $engine = (string)$settings->getSetting('spa_navigation_engine', 'turbo');
            $source = htmlspecialchars(asset('js/spa-navigation.js'), ENT_QUOTES, 'UTF-8');
            $integrity = htmlspecialchars(asset_integrity('js/spa-navigation.js'), ENT_QUOTES, 'UTF-8');

            return "<script src='{$source}' integrity='{$integrity}' crossorigin='anonymous' data-spa-engine='{$engine}' data-turbo-drive='true'></script>";
        });
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('SpaNavigationPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'spa_navigation'));

        $apiFile = \App\Core\Path::plugin('SpaNavigationPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'spa_navigation'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('SpaNavigationPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('spa_navigation', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('SpaNavigationPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('spa_navigation', 'plugin.spa_navigation', $viewDir, [
  0 => 'admin/spa/index',
])];
        }

        return [];
    }
}
