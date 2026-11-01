<?php

declare(strict_types=1);

namespace App\Plugins\BookmarksPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Container;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Repositories\BookmarkCollectionRepositoryInterface;
use App\Infrastructure\Persistence\DatabaseBookmarkCollectionRepository;

final class BookmarksPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('bookmarks', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(BookmarkCollectionRepositoryInterface::class, function () use ($context) {
            return new DatabaseBookmarkCollectionRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(\App\Domain\Repositories\BookmarkRepositoryInterface::class, function () use ($context) {
            return new \App\Infrastructure\Persistence\EntityManagerBookmarkRepository($context->get(EntityStoreInterface::class));
        });
    }

    public function routes(): array
    {
        return [];
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'bookmarks',
            \App\Core\Path::plugin('BookmarksPlugin', 'Resources/lang')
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
