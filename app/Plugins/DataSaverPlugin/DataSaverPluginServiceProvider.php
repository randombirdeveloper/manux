<?php

declare(strict_types=1);

namespace App\Plugins\DataSaverPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteScope;

final class DataSaverPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('data_saver', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
    }

    public function boot(RuntimeContext $context): void
    {
        DataSaverPlugin::bootPlugin();
    }

    public function routes(): array
    {
        $definitions = [];
        $apiFile = \App\Core\Path::plugin('DataSaverPlugin', 'Infrastructure/Http/Routes/api.php');
        if (file_exists($apiFile)) {
            $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'data_saver'));
        }

        $webFile = \App\Core\Path::plugin('DataSaverPlugin', 'Infrastructure/Http/Routes/web.php');
        if (file_exists($webFile)) {
            $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'data_saver'));
        }

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('DataSaverPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('data_saver', $locale, $group, [], $file);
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
