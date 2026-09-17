<?php

declare(strict_types=1);

namespace App\Plugins\ReactionsPlugin;


use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Container;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;

final class ReactionsPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('reactions', FeatureType::PLUGIN, self::class, 100);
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
        return [];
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
