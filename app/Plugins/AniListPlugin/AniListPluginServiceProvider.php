<?php

declare(strict_types=1);

namespace App\Plugins\AniListPlugin;

use App\Application\Contracts\HttpClientInterface;
use App\Core\Container;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Plugins\AniListPlugin\Services\AniListApiClient;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class AniListPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('anilist', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(AniListApiClient::class, function (Container $c): AniListApiClient {
            return new AniListApiClient(
                $c->has(HttpClientInterface::class) ? $c->get(HttpClientInterface::class) : null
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
            $file = \App\Core\Path::plugin('AniListPlugin', "Resources/lang/{$locale}/plugins.php");
            if (file_exists($file)) {
                $sources[] = new TranslationSource('anilist', $locale, 'plugins', [], $file);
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
        AniListPlugin::setAttached(true);
    }
}
