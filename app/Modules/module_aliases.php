<?php

declare(strict_types=1);

namespace App\Modules;

$entityAliases = [
    \App\Domain\Entities\Category::class => 'App\\Modules\\Forum\\Domain\\Entity\\Category',
    \App\Domain\Entities\Thread::class => 'App\\Modules\\Forum\\Domain\\Entity\\Thread',
    \App\Domain\Entities\Post::class => 'App\\Modules\\Forum\\Domain\\Entity\\Post',
    \App\Domain\Entities\Tag::class => 'App\\Modules\\Forum\\Domain\\Entity\\Tag',
    \App\Domain\Entities\ThreadTag::class => 'App\\Modules\\Forum\\Domain\\Entity\\ThreadTag',
    \App\Domain\Entities\ThreadPrefix::class => 'App\\Modules\\Forum\\Domain\\Entity\\ThreadPrefix',
    \App\Domain\Entities\Poll::class => 'App\\Modules\\Forum\\Domain\\Entity\\Poll',
    \App\Domain\Entities\PollOption::class => 'App\\Modules\\Forum\\Domain\\Entity\\PollOption',
    \App\Domain\Entities\PostRevision::class => 'App\\Modules\\Forum\\Domain\\Entity\\PostRevision',

    \App\Domain\Entities\User::class => 'App\\Modules\\IdentityAccess\\Domain\\Entity\\User',
    \App\Domain\Entities\Tenant::class => 'App\\Modules\\IdentityAccess\\Domain\\Entity\\Tenant',
    \App\Domain\Entities\TenantMembership::class => 'App\\Modules\\IdentityAccess\\Domain\\Entity\\TenantMembership',
    \App\Domain\Entities\Role::class => 'App\\Modules\\IdentityAccess\\Domain\\Entity\\Role',
    \App\Domain\Entities\Permission::class => 'App\\Modules\\IdentityAccess\\Domain\\Entity\\Permission',
    \App\Domain\Entities\RolePermission::class => 'App\\Modules\\IdentityAccess\\Domain\\Entity\\RolePermission',
    \App\Domain\Entities\PersonalAccessTokenEntity::class => 'App\\Modules\\IdentityAccess\\Domain\\Entity\\PersonalAccessToken',
    \App\Domain\Entities\OAuthIdentity::class => 'App\\Modules\\IdentityAccess\\Domain\\Entity\\OAuthIdentity',
    \App\Domain\Entities\LegacyUserPassword::class => 'App\\Modules\\IdentityAccess\\Domain\\Entity\\LegacyUserPassword',

    \App\Domain\Entities\Vote::class => 'App\\Modules\\Engagement\\Domain\\Entity\\Vote',
    \App\Domain\Entities\Bookmark::class => 'App\\Modules\\Engagement\\Domain\\Entity\\Bookmark',
    \App\Domain\Entities\ThreadSubscription::class => 'App\\Modules\\Engagement\\Domain\\Entity\\ThreadSubscription',
    \App\Domain\Entities\Badge::class => 'App\\Modules\\Engagement\\Domain\\Entity\\Badge',
    \App\Domain\Entities\UserBadge::class => 'App\\Modules\\Engagement\\Domain\\Entity\\UserBadge',
    \App\Domain\Entities\DailyQuest::class => 'App\\Modules\\Engagement\\Domain\\Entity\\DailyQuest',
    \App\Domain\Entities\UserQuestProgress::class => 'App\\Modules\\Engagement\\Domain\\Entity\\UserQuestProgress',
    \App\Domain\Entities\ReputationShopItem::class => 'App\\Modules\\Engagement\\Domain\\Entity\\ReputationShopItem',
    \App\Domain\Entities\ReputationPurchase::class => 'App\\Modules\\Engagement\\Domain\\Entity\\ReputationPurchase',
    \App\Domain\Entities\UserStreak::class => 'App\\Modules\\Engagement\\Domain\\Entity\\UserStreak',
    \App\Domain\Entities\PostReaction::class => 'App\\Modules\\Engagement\\Domain\\Entity\\PostReaction',
    \App\Domain\Entities\PostReactionSummary::class => 'App\\Modules\\Engagement\\Domain\\Entity\\PostReactionSummary',

    \App\Domain\Entities\Conversation::class => 'App\\Modules\\Messaging\\Domain\\Entity\\Conversation',
    \App\Domain\Entities\ConversationMessage::class => 'App\\Modules\\Messaging\\Domain\\Entity\\ConversationMessage',
    \App\Domain\Entities\NotificationEntity::class => 'App\\Modules\\Messaging\\Domain\\Entity\\Notification',
    \App\Domain\Entities\NotificationPreference::class => 'App\\Modules\\Messaging\\Domain\\Entity\\NotificationPreference',

    \App\Domain\Entities\Report::class => 'App\\Modules\\Moderation\\Domain\\Entity\\Report',

    \App\Domain\Entities\PageLayout::class => 'App\\Modules\\Experience\\Domain\\Entity\\PageLayout',
    \App\Domain\Entities\LayoutRevision::class => 'App\\Modules\\Experience\\Domain\\Entity\\LayoutRevision',
    \App\Domain\Entities\ThemeCustomization::class => 'App\\Modules\\Experience\\Domain\\Entity\\ThemeCustomization',

    \App\Domain\Entities\AuditLog::class => 'App\\Modules\\Operations\\Domain\\Entity\\AuditLog',
    \App\Domain\Entities\OutboxMessage::class => 'App\\Modules\\Operations\\Domain\\Entity\\OutboxMessage',
    \App\Domain\Entities\FailedJob::class => 'App\\Modules\\Operations\\Domain\\Entity\\FailedJob',
    \App\Domain\Entities\SystemSetting::class => 'App\\Modules\\Operations\\Domain\\Entity\\SystemSetting',
    \App\Domain\Entities\Webhook::class => 'App\\Modules\\Operations\\Domain\\Entity\\Webhook',
    \App\Domain\Entities\Announcement::class => 'App\\Modules\\Operations\\Domain\\Entity\\Announcement',
    \App\Domain\Entities\FirewallBan::class => 'App\\Modules\\Operations\\Domain\\Entity\\FirewallBan',
    \App\Domain\Entities\SearchQueryLog::class => 'App\\Modules\\Operations\\Domain\\Entity\\SearchQueryLog',
    \App\Domain\Entities\AiSummary::class => 'App\\Modules\\Operations\\Domain\\Entity\\AiSummary',
    \App\Domain\Entities\DmConversation::class => 'App\\Modules\\Messaging\\Domain\\Entity\\DmConversation',
    \App\Domain\Entities\DmParticipant::class => 'App\\Modules\\Messaging\\Domain\\Entity\\DmParticipant',
    \App\Domain\Entities\DmMessage::class => 'App\\Modules\\Messaging\\Domain\\Entity\\DmMessage',
    \App\Domain\Entities\SecurityLoginAttempt::class => 'App\\Modules\\IdentityAccess\\Domain\\Entity\\SecurityLoginAttempt',
    \App\Domain\Entities\UserSecuritySession::class => 'App\\Modules\\IdentityAccess\\Domain\\Entity\\UserSecuritySession',
    \App\Domain\Entities\UserTwoFactorAuth::class => 'App\\Modules\\IdentityAccess\\Domain\\Entity\\UserTwoFactorAuth',
    \App\Domain\Entities\TwoFactorRecoveryCode::class => 'App\\Modules\\IdentityAccess\\Domain\\Entity\\TwoFactorRecoveryCode',
    \App\Domain\Entities\BlockRoleLimit::class => 'App\\Modules\\Engagement\\Domain\\Entity\\BlockRoleLimit',
    \App\Domain\Entities\UserBlock::class => 'App\\Modules\\Engagement\\Domain\\Entity\\UserBlock',
    \App\Domain\Entities\SiteSeoSetting::class => 'App\\Modules\\Experience\\Domain\\Entity\\SiteSeoSetting',
    \App\Domain\Entities\ThreadSeoMetadata::class => 'App\\Modules\\Experience\\Domain\\Entity\\ThreadSeoMetadata',
];

foreach ($entityAliases as $original => $alias) {
    if (class_exists($original) && !class_exists($alias, false)) {
        class_alias($original, $alias);
    }
}
