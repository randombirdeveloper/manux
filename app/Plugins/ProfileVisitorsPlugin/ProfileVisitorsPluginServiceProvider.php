<?php

declare(strict_types=1);

namespace App\Plugins\ProfileVisitorsPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Container;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Plugins\ProfileVisitorsPlugin\Services\ProfileVisitorService;

final class ProfileVisitorsPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('profile_visitors', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $container = $context;
        $container->singleton(ProfileVisitorService::class, function () use ($container) {
            return new ProfileVisitorService(
                $container->get(\App\Domain\Repositories\ProfileVisitorRepositoryInterface::class),
                $container->has(\App\Domain\Repositories\UserPrivacySettingRepositoryInterface::class) ? $container->get(\App\Domain\Repositories\UserPrivacySettingRepositoryInterface::class) : null,
                $container->has(\App\Settings\SettingsSchemaManager::class) ? $container->get(\App\Settings\SettingsSchemaManager::class) : null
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
            'profile_visitors',
            \App\Core\Path::plugin('ProfileVisitorsPlugin', 'Resources/lang')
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
