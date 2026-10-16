<?php

declare(strict_types=1);

namespace App\Plugins\SocialRelationsPlugin;


final class SocialRelationsPlugin
{
    public function getName(): string
    {
        return 'SocialRelationsPlugin';
    }

    public function getSlug(): string
    {
        return 'social-relations';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getDescription(): string
    {
        return 'Manages user friendships and following relations.';
    }

    public function getAuthor(): string
    {
        return 'Forum Team';
    }

    public function register(\App\Core\Container $container): void
    {
        (new SocialRelationsPluginServiceProvider())->register($container);
    }

    public function boot(\App\Core\Container $container): void
    {
        (new SocialRelationsPluginServiceProvider())->boot($container);
    }

    public function detach(): void
    {
        \App\Events\Hook::removeHooksByOwner('social-relations');
        \App\View\SlotRegistry::unregisterOwner('social-relations');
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
