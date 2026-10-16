<?php

declare(strict_types=1);

namespace App\Plugins\SceneFinderPlugin;

use App\Core\Container;
use App\Plugins\SceneFinderPlugin\Services\TraceMoeClient;

final class SceneFinderPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.scene_finder.name');
    }

    public function getSlug(): string
    {
        return 'scene-finder';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.scene_finder.author');
    }

    public function getDescription(): string
    {
        return __('plugins.scene_finder.description');
    }

    public function register(Container $container): void
    {
        (new SceneFinderPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        (new SceneFinderPluginServiceProvider())->boot($container);
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
    }

    public function attach(?Container $container = null): void
    {
        self::$attached = true;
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
