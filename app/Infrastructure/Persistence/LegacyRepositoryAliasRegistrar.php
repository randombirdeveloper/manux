<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use Framework\Contracts\Extension\RegistrationContext;

final class LegacyRepositoryAliasRegistrar
{
    private const MAPPINGS = [
        \App\Domain\Repositories\BadgeRepositoryInterface::class => \App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface::class,
        \App\Domain\Repositories\PostReactionRepositoryInterface::class => \App\Modules\Engagement\Domain\Repository\PostReactionRepositoryInterface::class,
        \App\Domain\Repositories\PurchaseRepositoryInterface::class => \App\Modules\Engagement\Domain\Repository\PurchaseRepositoryInterface::class,
        \App\Domain\Repositories\QuestProgressRepositoryInterface::class => \App\Modules\Engagement\Domain\Repository\QuestProgressRepositoryInterface::class,
        \App\Domain\Repositories\QuestRepositoryInterface::class => \App\Modules\Engagement\Domain\Repository\QuestRepositoryInterface::class,
        \App\Domain\Repositories\ShopRepositoryInterface::class => \App\Modules\Engagement\Domain\Repository\ShopRepositoryInterface::class,
        \App\Domain\Repositories\StreakRepositoryInterface::class => \App\Modules\Engagement\Domain\Repository\StreakRepositoryInterface::class,
        \App\Domain\Repositories\UserBadgeRepositoryInterface::class => \App\Modules\Engagement\Domain\Repository\UserBadgeRepositoryInterface::class,
        \App\Domain\Repositories\UserBlockRepositoryInterface::class => \App\Modules\Moderation\Domain\Repository\UserBlockRepositoryInterface::class,
        \App\Domain\Repositories\VoteRepositoryInterface::class => \App\Modules\Engagement\Domain\Repository\VoteRepositoryInterface::class,
        \App\Domain\Repositories\AttachmentRepositoryInterface::class => \App\Modules\Experience\Domain\Repository\AttachmentRepositoryInterface::class,
        \App\Domain\Repositories\ForumLayoutSettingsRepositoryInterface::class => \App\Modules\Experience\Domain\Repository\ForumLayoutSettingsRepositoryInterface::class,
        \App\Application\Contracts\PageLayoutRepositoryInterface::class => \App\Modules\Experience\Domain\Repository\PageLayoutRepositoryInterface::class,
        \App\Domain\Repositories\LayoutRevisionRepositoryInterface::class => \App\Modules\Experience\Domain\Repository\LayoutRevisionRepositoryInterface::class,
        \App\Domain\Repositories\SeoMetadataRepositoryInterface::class => \App\Modules\Experience\Domain\Repository\SeoMetadataRepositoryInterface::class,
        \App\Application\Contracts\ThemeCustomizationRepositoryInterface::class => \App\Modules\Experience\Domain\Repository\ThemeCustomizationRepositoryInterface::class,
        \App\Domain\Repositories\CategoryAccessRepositoryInterface::class => \App\Modules\Forum\Domain\Repository\CategoryAccessRepositoryInterface::class,
        \App\Domain\Repositories\CategoryRepositoryInterface::class => \App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface::class,
        \App\Domain\Repositories\PollOptionRepositoryInterface::class => \App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface::class,
        \App\Domain\Repositories\PollRepositoryInterface::class => \App\Modules\Forum\Domain\Repository\PollRepositoryInterface::class,
        \App\Domain\Repositories\PostRepositoryInterface::class => \App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class,
        \App\Domain\Repositories\PostRevisionRepositoryInterface::class => \App\Modules\Forum\Domain\Repository\PostRevisionRepositoryInterface::class,
        \App\Domain\Repositories\TagRepositoryInterface::class => \App\Modules\Forum\Domain\Repository\TagRepositoryInterface::class,
        \App\Domain\Repositories\ThreadPrefixRepositoryInterface::class => \App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface::class,
        \App\Domain\Repositories\ThreadRepositoryInterface::class => \App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class,
        \App\Domain\Repositories\ThreadTagRepositoryInterface::class => \App\Modules\Forum\Domain\Repository\ThreadTagRepositoryInterface::class,
        \App\Domain\Repositories\OAuthIdentityRepositoryInterface::class => \App\Modules\IdentityAccess\Domain\Repository\OAuthIdentityRepositoryInterface::class,
        \App\Domain\Repositories\PasswordResetRepositoryInterface::class => \App\Modules\IdentityAccess\Domain\Repository\PasswordResetRepositoryInterface::class,
        \App\Domain\Repositories\PermissionRepositoryInterface::class => \App\Modules\IdentityAccess\Domain\Repository\PermissionRepositoryInterface::class,
        \App\Domain\Repositories\RecoveryCodeRepositoryInterface::class => \App\Modules\IdentityAccess\Domain\Repository\RecoveryCodeRepositoryInterface::class,
        \App\Domain\Repositories\RolePermissionRepositoryInterface::class => \App\Modules\IdentityAccess\Domain\Repository\RolePermissionRepositoryInterface::class,
        \App\Domain\Repositories\RoleRepositoryInterface::class => \App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface::class,
        \App\Domain\Repositories\TenantMembershipRepositoryInterface::class => \App\Modules\IdentityAccess\Domain\Repository\TenantMembershipRepositoryInterface::class,
        \App\Domain\Repositories\TenantRepositoryInterface::class => \App\Modules\IdentityAccess\Domain\Repository\TenantRepositoryInterface::class,
        \App\Domain\Repositories\UserRepositoryInterface::class => \App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class,
        \App\Domain\Repositories\UserSessionRepositoryInterface::class => \App\Modules\IdentityAccess\Domain\Repository\UserSessionRepositoryInterface::class,
        \App\Domain\Repositories\ConversationMessageRepositoryInterface::class => \App\Modules\Messaging\Domain\Repository\ConversationMessageRepositoryInterface::class,
        \App\Domain\Repositories\ConversationRepositoryInterface::class => \App\Modules\Messaging\Domain\Repository\ConversationRepositoryInterface::class,
        \App\Domain\Repositories\DigestDeliveryRepositoryInterface::class => \App\Modules\Messaging\Domain\Repository\DigestDeliveryRepositoryInterface::class,
        \App\Domain\Repositories\NotificationPreferenceRepositoryInterface::class => \App\Modules\Messaging\Domain\Repository\NotificationPreferenceRepositoryInterface::class,
        \App\Domain\Repositories\NotificationRepositoryInterface::class => \App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface::class,
        \App\Domain\Repositories\ReportRepositoryInterface::class => \App\Modules\Moderation\Domain\Repository\ReportRepositoryInterface::class,
        \App\Domain\Repositories\WarningReasonRepositoryInterface::class => \App\Modules\Moderation\Domain\Repository\WarningReasonRepositoryInterface::class,
        \App\Domain\Repositories\WarningRepositoryInterface::class => \App\Modules\Moderation\Domain\Repository\WarningRepositoryInterface::class,
        \App\Domain\Repositories\AuditLogRepositoryInterface::class => \App\Modules\Operations\Domain\Repository\AuditLogRepositoryInterface::class,
        \App\Domain\Repositories\OutboxRepositoryInterface::class => \App\Modules\Operations\Domain\Repository\OutboxRepositoryInterface::class,
        \App\Domain\Repositories\SettingsRepositoryInterface::class => \App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface::class,
        \App\Domain\Repositories\WebhookDeliveryRepositoryInterface::class => \App\Modules\Operations\Domain\Repository\WebhookDeliveryRepositoryInterface::class,
        \App\Domain\Repositories\WebhookRepositoryInterface::class => \App\Modules\Operations\Domain\Repository\WebhookRepositoryInterface::class,
        \App\Application\Contracts\FailedJobRepositoryInterface::class => \App\Modules\Operations\Domain\Repository\FailedJobRepositoryInterface::class,
    ];

    public static function register(RegistrationContext $context): void
    {
        foreach (self::MAPPINGS as $legacy => $canonical) {
            if (interface_exists($legacy) && interface_exists($canonical)) {
                $context->singleton($legacy, static function () use ($context, $canonical) {
                    return $context->get($canonical);
                });
            }
        }

        $emDirect = [
            \App\Domain\Repositories\UserFollowRepositoryInterface::class => \App\Infrastructure\Persistence\EntityManagerUserFollowRepository::class,
            \App\Domain\Repositories\ReadPositionRepositoryInterface::class => \App\Infrastructure\Persistence\EntityManagerReadPositionRepository::class,
            \App\Domain\Repositories\UserFriendshipRepositoryInterface::class => \App\Infrastructure\Persistence\EntityManagerUserFriendshipRepository::class,
            \App\Domain\Repositories\UserPrivacySettingRepositoryInterface::class => \App\Infrastructure\Persistence\EntityManagerUserPrivacySettingRepository::class,
            \App\Domain\Repositories\PendingEmailChangeRepositoryInterface::class => \App\Infrastructure\Persistence\EntityManagerPendingEmailChangeRepository::class,
            \App\Domain\Repositories\CategoryModeratorRepositoryInterface::class => \App\Infrastructure\Persistence\EntityManagerCategoryModeratorRepository::class,
            \App\Domain\Repositories\ForumLayoutRevisionRepositoryInterface::class => \App\Infrastructure\Persistence\PdoForumLayoutRevisionRepository::class,
            \App\Domain\Repositories\ProfileVisitorRepositoryInterface::class => \App\Infrastructure\Persistence\EntityManagerProfileVisitorRepository::class,
            \App\Domain\Repositories\BookmarkRepositoryInterface::class => \App\Infrastructure\Persistence\EntityManagerBookmarkRepository::class,
            \App\Domain\Repositories\SubscriptionRepositoryInterface::class => \App\Infrastructure\Persistence\EntityManagerSubscriptionRepository::class,
        ];

        foreach ($emDirect as $interface => $repoClass) {
            if (!$context->has($interface) && interface_exists($interface) && class_exists($repoClass)) {
                $context->singleton($interface, static function () use ($context, $repoClass) {
                    $em = $context->has(\App\Application\Contracts\EntityStoreInterface::class)
                        ? $context->get(\App\Application\Contracts\EntityStoreInterface::class)
                        : null;
                    return new $repoClass($em);
                });
            }
        }
    }
}
