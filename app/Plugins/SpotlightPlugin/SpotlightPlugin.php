<?php

declare(strict_types=1);

namespace App\Plugins\SpotlightPlugin;

use App\Core\Container;
use App\Http\Router;

class SpotlightPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.spotlight.name');
    }

    public function getSlug(): string
    {
        return 'spotlight';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.spotlight.author');
    }

    public function getDescription(): string
    {
        return __('plugins.spotlight.description');
    }

    public function register(Container $container): void
    {
        (new SpotlightPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        (new SpotlightPluginServiceProvider())->boot($container);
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
