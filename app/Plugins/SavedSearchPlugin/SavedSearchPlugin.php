<?php

declare(strict_types=1);

namespace App\Plugins\SavedSearchPlugin;

use App\Plugins\PluginInterface;

final class SavedSearchPlugin implements PluginInterface
{
    public function getName(): string
    {
        return 'SavedSearchPlugin';
    }

    public function getSlug(): string
    {
        return 'saved-search';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getDescription(): string
    {
        return 'Manages saved searches and automated search matching.';
    }

    public function getAuthor(): string
    {
        return 'Forum Team';
    }

    public function register(\App\Core\Container $container): void
    {
        (new SavedSearchPluginServiceProvider())->register($container);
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
