<?php

declare(strict_types=1);

namespace App\Plugins\SocialRelationsPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Container;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;

final class SocialRelationsPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('social_relations', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
    }

    public function routes(): array
    {
        return [];
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('SocialRelationsPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('social_relations', $locale, $group, [], $file);
                }
            }
        }
        return $sources;
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        return [];
    }

    public function boot(RuntimeContext $context): void
    {
        \App\Events\Hook::addFilter('user.relationship.are_friends', static function (bool $current, array $ctx) use ($context): bool {
            $userId = (int)($ctx['user_id'] ?? 0);
            $targetUserId = (int)($ctx['target_user_id'] ?? 0);
            if ($userId <= 0 || $targetUserId <= 0) {
                return false;
            }
            $repo = $ctx['friendships'] ?? ($context->has(\App\Domain\Repositories\UserFriendshipRepositoryInterface::class) ? $context->get(\App\Domain\Repositories\UserFriendshipRepositoryInterface::class) : null);
            if ($repo instanceof \App\Domain\Repositories\UserFriendshipRepositoryInterface) {
                return $repo->areFriends($userId, $targetUserId);
            }
            return false;
        }, 10, 'social-relations');
    }
}
