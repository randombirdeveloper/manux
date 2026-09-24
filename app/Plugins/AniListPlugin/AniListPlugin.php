<?php

declare(strict_types=1);

namespace App\Plugins\AniListPlugin;

use App\Core\Container;
use App\Plugins\Contracts\ScheduledTaskContributorInterface;
use App\Plugins\PluginInterface;

final class AniListPlugin implements PluginInterface, ScheduledTaskContributorInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return 'AniListPlugin';
    }

    public function getSlug(): string
    {
        return 'anilist';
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
        return 'Connects AniList GraphQL API for anime/manga search and one-way user list synchronization.';
    }

    public function register(Container $container): void
    {
        (new AniListPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;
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

    public function getScheduledTasks(): array
    {
        return [];
    }
}
