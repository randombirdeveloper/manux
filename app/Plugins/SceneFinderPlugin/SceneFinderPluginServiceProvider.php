<?php

declare(strict_types=1);

namespace App\Plugins\SceneFinderPlugin;

use App\Application\Contracts\HttpClientInterface;
use App\Core\Container;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Plugins\SceneFinderPlugin\Services\TraceMoeClient;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class SceneFinderPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('scene_finder', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(TraceMoeClient::class, function (Container $c): TraceMoeClient {
            return new TraceMoeClient(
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
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'scene_finder',
            \App\Core\Path::plugin('SceneFinderPlugin', 'Resources/lang')
        );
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
        SceneFinderPlugin::setAttached(true);
    }
}
