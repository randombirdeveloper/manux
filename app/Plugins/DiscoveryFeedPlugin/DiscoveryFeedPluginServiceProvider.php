<?php

declare(strict_types=1);

namespace App\Plugins\DiscoveryFeedPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Container;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;

final class DiscoveryFeedPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('discovery_feed', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
    }

    public function routes(): array
    {
        return [];
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'discovery_feed',
            \App\Core\Path::plugin('DiscoveryFeedPlugin', 'Resources/lang')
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
        \App\Events\Hook::addFilter('forum.navigation.explore', static function (array $items, array $context): array {
            $locale = (string)($context['locale'] ?? 'tr');
            $url = route('discovery.index', [], $locale);
            $items[] = [
                'key' => 'discovery_feed',
                'label' => (string)__('theme.sidebar_nav.feed', [], $locale),
                'url' => $url,
                'icon' => 'fa-compass',
            ];
            return $items;
        }, 10, 'discovery_feed');
    }
}
