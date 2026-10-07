<?php

declare(strict_types=1);

namespace App\Plugins\AdultContentPlugin;

use App\Plugins\PluginInterface;

final class AdultContentPlugin implements PluginInterface
{
    public function getName(): string
    {
        return 'AdultContentPlugin';
    }

    public function getSlug(): string
    {
        return 'adult_content';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getDescription(): string
    {
        return 'Enforces age restrictions (+18), birthdate verification, and multi-channel content protection.';
    }

    public function getAuthor(): string
    {
        return 'Forum Team';
    }

    public function register(\App\Core\Container $container): void
    {
        (new AdultContentPluginServiceProvider())->register($container);
    }

    public function boot(\App\Core\Container $container): void
    {
        \App\Events\Hook::addFilter('content_access.guard_active', static fn (bool $active): bool => true, 10, 'adult_content');
    }

    public function detach(): void
    {
        \App\Events\Hook::removeHooksByOwner('adult_content');
        \App\View\SlotRegistry::unregisterOwner('adult_content');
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
