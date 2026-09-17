<?php

declare(strict_types=1);

namespace App\Plugins\SocialRelationsPlugin;

use App\Plugins\PluginInterface;

final class SocialRelationsPlugin implements PluginInterface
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
        \App\Events\Hook::addFilter('user.relationship.are_friends', static function (bool $current, array $context) use ($container): bool {
            $userId = (int)($context['user_id'] ?? 0);
            $targetUserId = (int)($context['target_user_id'] ?? 0);
            if ($userId <= 0 || $targetUserId <= 0) {
                return false;
            }
            $repo = $context['friendships'] ?? ($container->has(\App\Domain\Repositories\UserFriendshipRepositoryInterface::class) ? $container->get(\App\Domain\Repositories\UserFriendshipRepositoryInterface::class) : null);
            if ($repo instanceof \App\Domain\Repositories\UserFriendshipRepositoryInterface) {
                return $repo->areFriends($userId, $targetUserId);
            }
            return false;
        }, 10, 'social-relations');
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
