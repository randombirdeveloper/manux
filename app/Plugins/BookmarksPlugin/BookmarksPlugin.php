<?php

declare(strict_types=1);

namespace App\Plugins\BookmarksPlugin;

use App\Plugins\PluginInterface;

final class BookmarksPlugin implements PluginInterface
{
    public function getName(): string
    {
        return 'BookmarksPlugin';
    }

    public function getSlug(): string
    {
        return 'bookmarks';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getDescription(): string
    {
        return 'Manages bookmarks, collections, and personal notes.';
    }

    public function getAuthor(): string
    {
        return 'Forum Team';
    }

    public function register(\App\Core\Container $container): void
    {
        (new BookmarksPluginServiceProvider())->register($container);
    }

    public function boot(\App\Core\Container $container): void
    {
    }

    public function getMigrations(): array
    {
        return [];
    }

    public function isEnabled(): bool
    {
        return true;
    }

    public function enable(): void
    {
    }

    public function disable(): void
    {
    }

    public function install(): void
    {
    }

    public function uninstall(): void
    {
    }
}
