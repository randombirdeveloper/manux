<?php

declare(strict_types=1);

namespace App\Plugins\ProfileVisitorsPlugin;

use App\Plugins\PluginInterface;

final class ProfileVisitorsPlugin implements PluginInterface
{
    public function getName(): string
    {
        return 'ProfileVisitorsPlugin';
    }

    public function getSlug(): string
    {
        return 'profile_visitors';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getDescription(): string
    {
        return 'Manages profile visits, deduplication, atomic upserts and privacy limits.';
    }

    public function getAuthor(): string
    {
        return 'Forum Team';
    }

    public function register(\App\Core\Container $container): void
    {
        (new ProfileVisitorsPluginServiceProvider())->register($container);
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

