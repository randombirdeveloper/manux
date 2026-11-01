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
        if ($context->has(\App\Modules\Discovery\Application\Service\FeedSourceRegistry::class)
            && $context->has(\App\Modules\Discovery\Infrastructure\Persistence\ForumFeedSource::class)) {
            $registry = $context->get(\App\Modules\Discovery\Application\Service\FeedSourceRegistry::class);
            $registry->register($context->get(\App\Modules\Discovery\Infrastructure\Persistence\ForumFeedSource::class));
        }
        if ($context->has(\App\Events\EventDispatcher::class)) {
            $dispatcher = $context->get(\App\Events\EventDispatcher::class);
            $resolveSubscriber = static function () use ($context): ?\App\Modules\Discovery\Application\Subscriber\FeedIndexingEventSubscriber {
                $em = $context->has(\App\Application\Contracts\EntityStoreInterface::class)
                    ? $context->get(\App\Application\Contracts\EntityStoreInterface::class)
                    : ($context->has(\App\Database\EntityManager::class) ? $context->get(\App\Database\EntityManager::class) : null);
                if (!$em instanceof \App\Application\Contracts\EntityStoreInterface) {
                    return null;
                }
                $indexer = $context->has(\App\Modules\Discovery\Application\Service\FeedTopicFeatureIndexer::class)
                    ? $context->get(\App\Modules\Discovery\Application\Service\FeedTopicFeatureIndexer::class)
                    : new \App\Modules\Discovery\Application\Service\FeedTopicFeatureIndexer($em);
                return new \App\Modules\Discovery\Application\Subscriber\FeedIndexingEventSubscriber($indexer, $em);
            };
            $dispatcher->listen(\App\Modules\Forum\Domain\Event\ThreadCreated::class, static function (object $event) use ($resolveSubscriber): void {
                $resolveSubscriber()?->onThreadCreated($event);
            });
            $dispatcher->listen(\App\Domain\Events\ThreadDeletedEvent::class, static function (object $event) use ($resolveSubscriber): void {
                $resolveSubscriber()?->onThreadDeleted($event);
            });
            $dispatcher->listen(\App\Plugins\BlogPlugin\Domain\Events\BlogPostPublishedEvent::class, static function (object $event) use ($resolveSubscriber): void {
                if (!function_exists('plugin_active') || plugin_active('blog')) {
                    $resolveSubscriber()?->onBlogPostPublished($event);
                }
            });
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
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources('discovery', \App\Core\Path::app('Modules/Discovery/Resources/lang'));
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
