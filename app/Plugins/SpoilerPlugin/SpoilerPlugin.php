<?php

declare(strict_types=1);

namespace App\Plugins\SpoilerPlugin;

use App\Core\Container;
use App\Core\FileLoader;
use App\Events\Hook;
use App\Plugins\Ports\MediaCatalogPort;
use App\Plugins\Ports\UserProgressPort;
use App\Plugins\SpoilerPlugin\Services\SpoilerParser;
use App\View\ShortcodeEngine;
use App\View\Theme\ThemeHookEngine;

class SpoilerPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.spoiler.name');
    }

    public function getSlug(): string
    {
        return 'spoiler';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.spoiler.author');
    }

    public function getDescription(): string
    {
        return __('plugins.spoiler.description');
    }

    public function register(Container $container): void
    {
        (new SpoilerPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;
        (new SpoilerPluginServiceProvider())->boot($container);
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
    }

    public function detach(): void
    {
        self::$attached = false;
    }

    public function attach(): void
    {
        self::$attached = true;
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
