<?php

declare(strict_types=1);

namespace App\Plugins\AnnouncementPlugin;

use App\Core\Container;
use App\Http\Router;
use App\View\Theme\ThemeHookEngine;

class AnnouncementPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.announcement.name');
    }

    public function getSlug(): string
    {
        return 'announcement';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.announcement.author');
    }

    public function getDescription(): string
    {
        return __('plugins.announcement.description');
    }

    public function register(Container $container): void
    {
    }

    public function boot(Container $container): void
    {
        (new AnnouncementPluginServiceProvider())->boot($container);
    }

    public function detach(): void
    {
        self::$attached = false;
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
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
