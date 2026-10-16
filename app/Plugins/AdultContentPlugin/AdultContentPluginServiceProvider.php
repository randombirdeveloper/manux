<?php

declare(strict_types=1);

namespace App\Plugins\AdultContentPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Application\Contracts\ContentAccessConstraintInterface;
use App\Application\Services\ContentAccessService;
use App\Core\Container;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Domain\Repositories\ThreadAdultContentRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;

final class AdultContentPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('adult_content', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $container = $context;
        $container->singleton(ThreadAdultContentRepositoryInterface::class, function () use ($container) {
            return new \App\Infrastructure\Persistence\EntityManagerThreadAdultContentRepository($container->get(\App\Application\Contracts\EntityStoreInterface::class));
        });

        $container->singleton(ContentAccessService::class, function () use ($container) {
            return new ContentAccessService(
                $container->get(ThreadAdultContentRepositoryInterface::class),
                $container->get(UserRepositoryInterface::class)
            );
        });

        $container->singleton(ContentAccessConstraintInterface::class, function () use ($container) {
            return $container->get(ContentAccessService::class);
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
            $dir = \App\Core\Path::plugin('AdultContentPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('adult_content', $locale, $group, [], $file);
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

    public function boot(RuntimeContext $context): void
    {
        \App\Events\Hook::addFilter('content_access.guard_active', static fn (bool $active): bool => true, 10, 'adult_content');
    }
}
