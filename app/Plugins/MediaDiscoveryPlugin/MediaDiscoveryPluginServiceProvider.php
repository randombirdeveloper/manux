<?php

declare(strict_types=1);

namespace App\Plugins\MediaDiscoveryPlugin;

use App\Core\Container;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Plugins\MediaDiscoveryPlugin\Services\TagRecommendationEngine;
use App\Plugins\Ports\MediaCatalogPort;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class MediaDiscoveryPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('media_discovery', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(TagRecommendationEngine::class, function (Container $c): TagRecommendationEngine {
            return new TagRecommendationEngine(
                $c->has(MediaCatalogPort::class) ? $c->get(MediaCatalogPort::class) : null
            );
        });
    }

    public function routes(): array
    {
        return [];
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $file = \App\Core\Path::plugin('MediaDiscoveryPlugin', "Resources/lang/{$locale}/plugins.php");
            if (file_exists($file)) {
                $sources[] = new TranslationSource('media_discovery', $locale, 'plugins', [], $file);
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

    public function boot(RuntimeContext $context): void
    {
        MediaDiscoveryPlugin::setAttached(true);
    }
}
