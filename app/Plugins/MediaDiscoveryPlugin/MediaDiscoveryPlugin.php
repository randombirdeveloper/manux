<?php

declare(strict_types=1);

namespace App\Plugins\MediaDiscoveryPlugin;

use App\Core\Container;
use App\Plugins\MediaDiscoveryPlugin\Services\TagRecommendationEngine;

final class MediaDiscoveryPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.media_discovery.name');
    }

    public function getSlug(): string
    {
        return 'media-discovery';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.media_discovery.author');
    }

    public function getDescription(): string
    {
        return __('plugins.media_discovery.description');
    }

    public function register(Container $container): void
    {
        (new MediaDiscoveryPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;
    }

    public function attach(?Container $container = null): void
    {
        self::$attached = true;
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
    }

    public function detach(): void
    {
        self::$attached = false;
    }

    public static function isAttached(): bool
    {
        return self::$attached;
    }

    public function getMigrations(): array
    {
        return [];
    }
}
