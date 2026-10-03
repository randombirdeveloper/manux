<?php

declare(strict_types=1);

namespace App\Plugins\DiscoveryFeedPlugin;

use App\Plugins\PluginInterface;

final class DiscoveryFeedPlugin implements PluginInterface
{
    public function getName(): string
    {
        return 'DiscoveryFeedPlugin';
    }

    public function getSlug(): string
    {
        return 'discovery-feed';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getDescription(): string
    {
        return 'Manages personalized discovery feed, user preferences, sessions, and interactions.';
    }

    public function getAuthor(): string
    {
        return 'Forum Team';
    }

    public function register(\App\Core\Container $container): void
    {
        (new DiscoveryFeedPluginServiceProvider())->register($container);
    }

    public function boot(\App\Core\Container $container): void
    {
        \App\Events\Hook::addFilter('forum.navigation.explore', static function (array $items, array $context): array {
            $locale = (string)($context['locale'] ?? 'tr');
            $url = route('discovery.index', [], $locale);
            $items[] = [
                'key' => 'discovery_feed',
                'label' => (string)__('theme.sidebar_nav.feed', [], $locale),
                'url' => $url,
                'icon' => 'fa-compass',
            ];
            return $items;
        }, 10, 'discovery_feed');
    }

    public function detach(): void
    {
        \App\Events\Hook::removeHooksByOwner('discovery_feed');
        \App\View\SlotRegistry::unregisterOwner('discovery_feed');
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
