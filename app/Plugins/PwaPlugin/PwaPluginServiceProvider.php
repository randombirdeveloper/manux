<?php

declare(strict_types=1);

namespace App\Plugins\PwaPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class PwaPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('pwa', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\PwaPlugin\Services\OfflineSyncService::class, function () {
            return new \App\Plugins\PwaPlugin\Services\OfflineSyncService();
        });

        $context->singleton(\App\Plugins\PwaPlugin\Services\CacheVersionManager::class, function () {
            return new \App\Plugins\PwaPlugin\Services\CacheVersionManager();
        });

        $context->singleton(\App\Plugins\PwaPlugin\Controllers\PwaApiController::class, function () use ($context) {
            return new \App\Plugins\PwaPlugin\Controllers\PwaApiController(
                $context->get(\App\Plugins\PwaPlugin\Services\OfflineSyncService::class),
                $context->get(\App\Plugins\PwaPlugin\Services\CacheVersionManager::class)
            );
        });
    }

    public function boot(RuntimeContext $context): void
    {
        PwaPlugin::setAttached(true);
        $registry = \App\Core\View\ViewRegistry::getDefaultInstance();
        $registry->registerSlot(new \App\Core\View\ViewSlotContribution('head', 'pwa', static function (): string {
            return \App\Core\FileLoader::capture('plugin.pwa.views.fragments.head');
        }));
        $registry->registerSlot(new \App\Core\View\ViewSlotContribution('scripts', 'pwa', static function (): string {
            return \App\Core\FileLoader::capture('plugin.pwa.views.fragments.scripts');
        }));
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('PwaPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'pwa'));

        $apiFile = \App\Core\Path::plugin('PwaPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'pwa'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('PwaPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('pwa', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('PwaPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('pwa', 'plugin.pwa', $viewDir, [
])];
        }

        return [];
    }
}
