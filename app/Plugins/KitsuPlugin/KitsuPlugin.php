<?php

declare(strict_types=1);

namespace App\Plugins\KitsuPlugin;

use App\Core\Container;

final class KitsuPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return 'KitsuPlugin';
    }

    public function getSlug(): string
    {
        return 'kitsu';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return 'Forum Team';
    }

    public function getDescription(): string
    {
        return 'Integrates Kitsu JSON:API for searching anime/manga and importing public user libraries.';
    }

    public function register(Container $container): void
    {
        (new KitsuPluginServiceProvider())->register($container);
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
