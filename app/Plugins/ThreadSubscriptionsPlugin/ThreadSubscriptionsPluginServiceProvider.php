<?php

declare(strict_types=1);

namespace App\Plugins\ThreadSubscriptionsPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Container;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;

final class ThreadSubscriptionsPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('thread_subscriptions', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Domain\Repositories\SubscriptionRepositoryInterface::class, function () use ($context) {
            return new \App\Infrastructure\Persistence\EntityManagerSubscriptionRepository($context->get(\App\Application\Contracts\EntityStoreInterface::class));
        });
    }

    public function routes(): array
    {
        return [];
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'thread_subscriptions',
            \App\Core\Path::plugin('ThreadSubscriptionsPlugin', 'Resources/lang')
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
    }
}
