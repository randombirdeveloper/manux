<?php

declare(strict_types=1);

namespace App\Modules\Discovery;

use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class DiscoveryServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('discovery', FeatureType::MODULE, self::class, 70);
    }

    public function register(RegistrationContext $context): void
    {
        \App\Modules\Discovery\Infrastructure\Persistence\DiscoveryRepositoryRegistrar::register($context);
    }

    public function boot(RuntimeContext $context): void
    {
        $container = function_exists('app') ? app() : \App\Core\Container::getInstance();
        if ($container->has(\App\Modules\Discovery\Application\Service\FeedSourceRegistry::class)
            && $container->has(\App\Modules\Discovery\Infrastructure\Persistence\ForumFeedSource::class)) {
            $registry = $container->get(\App\Modules\Discovery\Application\Service\FeedSourceRegistry::class);
            $registry->register($container->get(\App\Modules\Discovery\Infrastructure\Persistence\ForumFeedSource::class));
        }
        if ($container->has(\App\Events\EventDispatcher::class)) {
            $dispatcher = $container->get(\App\Events\EventDispatcher::class);
            $subscriber = new \App\Modules\Discovery\Application\Subscriber\FeedIndexingEventSubscriber();
            $subscriber->subscribe($dispatcher);
        }
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\FileLoader::path('routes.discovery.web');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, null));

        $apiFile = \App\Core\FileLoader::path('routes.discovery.api');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, null));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::app("Modules/Discovery/Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('discovery', $locale, $group, [], $file);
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
