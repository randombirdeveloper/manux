<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Admin\Categories\CategoryCommandService;
use App\Application\Admin\Categories\CategoryImageUploaderInterface;
use App\Application\Admin\Categories\CategorySeoWriterInterface;
use App\Application\Admin\Badges\BadgeCommandService;
use App\Application\Contracts\AuditReaderInterface;
use App\Application\Contracts\BackupManagerInterface;
use App\Application\Contracts\DiffRendererInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\FailedJobRepositoryInterface as LegacyFailedJobRepositoryInterface;
use App\Application\Contracts\InstantSearchProviderInterface;
use App\Domain\Repositories\LayoutRevisionRepositoryInterface as LegacyLayoutRevisionRepositoryInterface;
use App\Application\Contracts\OAuthIdentityRepositoryInterface as LegacyOAuthIdentityRepositoryInterface;
use App\Application\Contracts\PageLayoutRepositoryInterface as LegacyPageLayoutRepositoryInterface;
use App\Application\Contracts\ReportRepositoryInterface as LegacyReportRepositoryInterface;
use App\Application\Contracts\ThemeCustomizationRepositoryInterface as LegacyThemeCustomizationRepositoryInterface;
use App\Core\ServiceProvider;
use App\Cqrs\Queries\Admin\CategoryQueryService;
use App\Cqrs\Queries\Admin\BadgeQueryService;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Repositories\AttachmentRepositoryInterface as LegacyAttachmentRepositoryInterface;
use App\Domain\Repositories\AuditLogRepositoryInterface as LegacyAuditLogRepositoryInterface;
use App\Domain\Repositories\BadgeRepositoryInterface as LegacyBadgeRepositoryInterface;
use App\Domain\Repositories\BookmarkRepositoryInterface;
use App\Domain\Repositories\CategoryAccessRepositoryInterface as LegacyCategoryAccessRepositoryInterface;
use App\Domain\Repositories\CategoryRepositoryInterface as LegacyCategoryRepositoryInterface;
use App\Domain\Repositories\ConversationMessageRepositoryInterface as LegacyConversationMessageRepositoryInterface;
use App\Domain\Repositories\ConversationRepositoryInterface as LegacyConversationRepositoryInterface;
use App\Domain\Repositories\DigestDeliveryRepositoryInterface as LegacyDigestDeliveryRepositoryInterface;
use App\Domain\Repositories\NotificationPreferenceRepositoryInterface as LegacyNotificationPreferenceRepositoryInterface;
use App\Domain\Repositories\NotificationRepositoryInterface as LegacyNotificationRepositoryInterface;
use App\Domain\Repositories\PasswordResetRepositoryInterface as LegacyPasswordResetRepositoryInterface;
use App\Domain\Repositories\PermissionRepositoryInterface as LegacyPermissionRepositoryInterface;
use App\Domain\Repositories\PollOptionRepositoryInterface as LegacyPollOptionRepositoryInterface;
use App\Domain\Repositories\PollRepositoryInterface as LegacyPollRepositoryInterface;
use App\Domain\Repositories\PostReactionRepositoryInterface as LegacyPostReactionRepositoryInterface;
use App\Domain\Repositories\PostRepositoryInterface as LegacyPostRepositoryInterface;
use App\Domain\Repositories\PostRevisionRepositoryInterface as LegacyPostRevisionRepositoryInterface;
use App\Domain\Repositories\PurchaseRepositoryInterface as LegacyPurchaseRepositoryInterface;
use App\Domain\Repositories\QuestProgressRepositoryInterface as LegacyQuestProgressRepositoryInterface;
use App\Domain\Repositories\QuestRepositoryInterface as LegacyQuestRepositoryInterface;
use App\Domain\Repositories\RecoveryCodeRepositoryInterface as LegacyRecoveryCodeRepositoryInterface;
use App\Domain\Repositories\RolePermissionRepositoryInterface as LegacyRolePermissionRepositoryInterface;
use App\Domain\Repositories\ReadPositionRepositoryInterface;
use App\Domain\Repositories\RoleRepositoryInterface as LegacyRoleRepositoryInterface;
use App\Domain\Repositories\SeoMetadataRepositoryInterface as LegacySeoMetadataRepositoryInterface;
use App\Domain\Repositories\SettingsRepositoryInterface as LegacySettingsRepositoryInterface;
use App\Domain\Repositories\ShopRepositoryInterface as LegacyShopRepositoryInterface;
use App\Domain\Repositories\StreakRepositoryInterface as LegacyStreakRepositoryInterface;
use App\Domain\Repositories\SubscriptionRepositoryInterface;
use App\Domain\Repositories\TagRepositoryInterface as LegacyTagRepositoryInterface;
use App\Domain\Repositories\TenantMembershipRepositoryInterface as LegacyTenantMembershipRepositoryInterface;
use App\Domain\Repositories\TenantRepositoryInterface as LegacyTenantRepositoryInterface;
use App\Domain\Repositories\ThreadPrefixRepositoryInterface as LegacyThreadPrefixRepositoryInterface;
use App\Domain\Repositories\ThreadRepositoryInterface as LegacyThreadRepositoryInterface;
use App\Domain\Repositories\ThreadTagRepositoryInterface as LegacyThreadTagRepositoryInterface;
use App\Domain\Repositories\TokenRepositoryInterface;
use App\Domain\Repositories\UserBadgeRepositoryInterface as LegacyUserBadgeRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface as LegacyUserRepositoryInterface;
use App\Domain\Repositories\UserSessionRepositoryInterface as LegacyUserSessionRepositoryInterface;
use App\Domain\Repositories\VoteRepositoryInterface as LegacyVoteRepositoryInterface;
use App\Domain\Repositories\WarningReasonRepositoryInterface as LegacyWarningReasonRepositoryInterface;
use App\Domain\Repositories\WarningRepositoryInterface as LegacyWarningRepositoryInterface;
use App\Domain\Repositories\WebhookDeliveryRepositoryInterface as LegacyWebhookDeliveryRepositoryInterface;
use App\Domain\Repositories\WebhookRepositoryInterface as LegacyWebhookRepositoryInterface;
use App\Http\Controllers\Api\V1\PostReactionApiController;
use App\I18n\Translator;
use App\Infrastructure\Persistence\DatabasePostReactionRepository;
use App\Infrastructure\Persistence\EntityFailedJobRepository;
use App\Infrastructure\Persistence\EntityManagerAuditLogRepository;
use App\Infrastructure\Persistence\EntityManagerBadgeRepository;
use App\Infrastructure\Persistence\EntityManagerBookmarkRepository;
use App\Infrastructure\Persistence\EntityManagerCategoryRepository;
use App\Infrastructure\Persistence\EntityManagerConversationRepository;
use App\Infrastructure\Persistence\EntityManagerNotificationRepository;
use App\Infrastructure\Persistence\EntityManagerPermissionRepository;
use App\Infrastructure\Persistence\EntityManagerPollOptionRepository;
use App\Infrastructure\Persistence\EntityManagerPollRepository;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerReadPositionRepository;
use App\Infrastructure\Persistence\EntityManagerRoleRepository;
use App\Infrastructure\Persistence\EntityManagerSettingsRepository;
use App\Infrastructure\Persistence\EntityManagerSubscriptionRepository;
use App\Infrastructure\Persistence\EntityManagerTagRepository;
use App\Infrastructure\Persistence\EntityManagerTenantMembershipRepository;
use App\Infrastructure\Persistence\EntityManagerTenantRepository;
use App\Infrastructure\Persistence\EntityManagerThreadPrefixRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerTokenRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Infrastructure\Persistence\EntityOAuthIdentityRepository;
use App\Infrastructure\Persistence\EntityReportRepository;
use App\Infrastructure\Services\BackupManager;
use App\Infrastructure\Services\DefaultAuditReader;
use App\Infrastructure\Services\DefaultInstantSearchProvider;
use App\Infrastructure\Services\DiffRenderer;
use App\Infrastructure\Services\LocalCategoryImageUploader;
use App\Infrastructure\Services\NullCategorySeoWriter;
use App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\PostReactionRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\PurchaseRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\QuestProgressRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\QuestRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\ShopRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\StreakRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\UserBadgeRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\UserBlockRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\VoteRepositoryInterface;
use App\Modules\Engagement\Infrastructure\Persistence\DatabasePurchaseRepository;
use App\Modules\Engagement\Infrastructure\Persistence\DatabaseQuestProgressRepository;
use App\Modules\Engagement\Infrastructure\Persistence\DatabaseQuestRepository;
use App\Modules\Engagement\Infrastructure\Persistence\DatabaseShopRepository;
use App\Modules\Engagement\Infrastructure\Persistence\DatabaseStreakRepository;
use App\Modules\Engagement\Infrastructure\Persistence\DatabaseUserBadgeRepository;
use App\Modules\Engagement\Infrastructure\Persistence\DatabaseUserBlockRepository;
use App\Modules\Engagement\Infrastructure\Persistence\DatabaseVoteRepository;
use App\Modules\Experience\Domain\Repository\AttachmentRepositoryInterface;
use App\Modules\Experience\Domain\Repository\CustomPageRepositoryInterface;
use App\Modules\Experience\Domain\Repository\LayoutRevisionRepositoryInterface;
use App\Modules\Experience\Domain\Repository\MalProfileRepositoryInterface;
use App\Modules\Experience\Domain\Repository\PageLayoutRepositoryInterface;
use App\Modules\Experience\Domain\Repository\ProfileDecorationRepositoryInterface;
use App\Modules\Experience\Domain\Repository\SeoMetadataRepositoryInterface;
use App\Modules\Experience\Domain\Repository\ThemeCustomizationRepositoryInterface;
use App\Modules\Experience\Domain\Repository\TranslationOverrideRepositoryInterface;
use App\Modules\Experience\Domain\Repository\UserThemePreferenceRepositoryInterface;
use App\Modules\Experience\Infrastructure\Persistence\DatabaseAttachmentRepository;
use App\Modules\Experience\Infrastructure\Persistence\DatabaseCustomPageRepository;
use App\Modules\Experience\Infrastructure\Persistence\DatabaseMalProfileRepository;
use App\Modules\Experience\Infrastructure\Persistence\DatabasePageLayoutRepository;
use App\Modules\Experience\Infrastructure\Persistence\DatabaseProfileDecorationRepository;
use App\Modules\Experience\Infrastructure\Persistence\DatabaseSeoMetadataRepository;
use App\Modules\Experience\Infrastructure\Persistence\DatabaseThemeCustomizationRepository;
use App\Modules\Experience\Infrastructure\Persistence\DatabaseTranslationOverrideRepository;
use App\Modules\Experience\Infrastructure\Persistence\DatabaseUserThemePreferenceRepository;
use App\Modules\Forum\Domain\Repository\CategoryAccessRepositoryInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRevisionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\TagRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadTagRepositoryInterface;
use App\Modules\Forum\Domain\Repository\TopicDraftRepositoryInterface;
use App\Modules\Forum\Infrastructure\Persistence\DatabaseCategoryAccessRepository;
use App\Modules\Forum\Infrastructure\Persistence\DatabasePostRevisionRepository;
use App\Modules\Forum\Infrastructure\Persistence\DatabaseThreadTagRepository;
use App\Modules\Forum\Infrastructure\Persistence\DatabaseTopicDraftRepository;
use App\Modules\IdentityAccess\Domain\Repository\HoneypotRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\LoginSecurityRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\OAuthIdentityRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\PasswordResetRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\PermissionRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RecoveryCodeRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RolePermissionRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\TenantMembershipRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\TenantRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\TwoFactorAuthRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserSessionRepositoryInterface;
use App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseHoneypotRepository;
use App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseLoginSecurityRepository;
use App\Modules\IdentityAccess\Infrastructure\Persistence\DatabasePasswordResetRepository;
use App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseRecoveryCodeRepository;
use App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseRolePermissionRepository;
use App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseTwoFactorAuthRepository;
use App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseUserSessionRepository;
use App\Modules\Messaging\Domain\Repository\ConversationMessageRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\ConversationRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\DigestDeliveryRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\DirectMessageRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\NewsletterRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\NotificationPreferenceRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface;
use App\Modules\Messaging\Infrastructure\Persistence\DatabaseConversationMessageRepository;
use App\Modules\Messaging\Infrastructure\Persistence\DatabaseDigestDeliveryRepository;
use App\Modules\Messaging\Infrastructure\Persistence\DatabaseDirectMessageRepository;
use App\Modules\Messaging\Infrastructure\Persistence\DatabaseNewsletterRepository;
use App\Modules\Messaging\Infrastructure\Persistence\DatabaseNotificationPreferenceRepository;
use App\Modules\Moderation\Domain\Repository\ReportRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\WarningReasonRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\WarningRepositoryInterface;
use App\Modules\Moderation\Infrastructure\Persistence\DatabaseWarningReasonRepository;
use App\Modules\Moderation\Infrastructure\Persistence\DatabaseWarningRepository;
use App\Modules\Operations\Domain\Repository\AnnouncementRepositoryInterface;
use App\Modules\Operations\Domain\Repository\AuditLogRepositoryInterface;
use App\Modules\Operations\Domain\Repository\FailedJobRepositoryInterface;
use App\Modules\Operations\Domain\Repository\FirewallRepositoryInterface;
use App\Modules\Operations\Domain\Repository\OutboxRepositoryInterface;
use App\Domain\Repositories\OutboxRepositoryInterface as LegacyOutboxRepositoryInterface;
use App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface;
use App\Modules\Operations\Domain\Repository\WebhookDeliveryRepositoryInterface;
use App\Modules\Operations\Domain\Repository\WebhookRepositoryInterface;
use App\Modules\Operations\Infrastructure\Persistence\DatabaseAnnouncementRepository;
use App\Modules\Operations\Infrastructure\Persistence\DatabaseFirewallRepository;
use App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository;
use App\Modules\Operations\Infrastructure\Persistence\DatabaseWebhookDeliveryRepository;
use App\Modules\Operations\Infrastructure\Persistence\DatabaseWebhookRepository;
use App\Shared\Domain\Clock\ClockInterface;
use App\Validation\Validator;

class DatabaseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(ClockInterface::class, function () {
            return new \App\Shared\Infrastructure\Clock\SystemClock();
        });

        $this->container->singleton(Connection::class, function () {
            $config = (array) \App\Core\Config::get('database', []);
            $default = $config['default'] ?? 'mariadb';
            $connConfig = $config['connections'][$default] ?? ($config['connections']['mariadb'] ?? []);
            return new Connection($connConfig);
        });

        $this->container->singleton(EntityManager::class, function () {
            return new EntityManager($this->container->get(Connection::class));
        });

        $this->container->singleton(EntityStoreInterface::class, function () {
            return $this->container->get(EntityManager::class);
        });

        $this->container->singleton(\App\Validation\ValidationPresenceVerifierInterface::class, function () {
            return new \App\Infrastructure\Validation\OrmValidationPresenceVerifier($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(BackupManagerInterface::class, function () {
            return new BackupManager();
        });

        $this->container->singleton(DiffRendererInterface::class, function () {
            return new DiffRenderer();
        });

        $this->container->singleton(AuditReaderInterface::class, function () {
            return new DefaultAuditReader($this->container->has(EntityStoreInterface::class) ? $this->container->get(EntityStoreInterface::class) : null);
        });

        $this->container->singleton(InstantSearchProviderInterface::class, function () {
            return new DefaultInstantSearchProvider(
                $this->container->has(\App\Search\SearchManager::class) ? $this->container->get(\App\Search\SearchManager::class) : null,
                $this->container->get(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class)
            );
        });

        $this->container->singleton(\App\Application\Contracts\SpotlightSearchProviderInterface::class, function () {
            return new \App\Infrastructure\Services\DefaultSpotlightSearchProvider(
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class),
                $this->container->get(Translator::class),
                $this->container->has(\Psr\Log\LoggerInterface::class) ? $this->container->get(\Psr\Log\LoggerInterface::class) : null,
                $this->container->get(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class),
                $this->container->get(\App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface::class),
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface::class)
            );
        });

        $this->container->singleton(\App\Settings\SettingsSchemaManager::class, function () {
            return new \App\Settings\SettingsSchemaManager($this->container->get(\App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface::class));
        });

        $this->container->singleton(\App\View\DataBinding\CategoryDataProvider::class, function () {
            return new \App\View\DataBinding\CategoryDataProvider($this->container->get(\App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface::class));
        });

        $this->container->singleton(\App\View\DataBinding\ThreadDataProvider::class, function () {
            return new \App\View\DataBinding\ThreadDataProvider($this->container->get(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class));
        });

        $this->container->singleton(\App\Services\ForumStatisticsService::class, function () {
            return new \App\Services\ForumStatisticsService(
                $this->container->has(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class) ? $this->container->get(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class) : null,
                $this->container->has(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class) ? $this->container->get(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class) : null,
                $this->container->has(\App\Domain\Repositories\UserRepositoryInterface::class) ? $this->container->get(\App\Domain\Repositories\UserRepositoryInterface::class) : null
            );
        });

        $this->container->singleton(\App\Services\ThemeResolutionService::class, function () {
            return new \App\Services\ThemeResolutionService(
                $this->container->has(\App\View\ThemeManager::class) ? $this->container->get(\App\View\ThemeManager::class) : null,
                $this->container->has(\App\View\ThemeCustomizer::class) ? $this->container->get(\App\View\ThemeCustomizer::class) : null,
                $this->container->has(\App\Modules\Experience\Domain\Repository\UserThemePreferenceRepositoryInterface::class) ? $this->container->get(\App\Modules\Experience\Domain\Repository\UserThemePreferenceRepositoryInterface::class) : null
            );
        });

        $this->container->singleton(CategoryCommandService::class, function () {
            return new CategoryCommandService(
                $this->container->get(\App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface::class),
                $this->container->get(\App\Modules\Forum\Domain\Repository\CategoryAccessRepositoryInterface::class),
                $this->container->has(\App\Shared\Application\Transaction\TransactionManagerInterface::class)
                    ? $this->container->get(\App\Shared\Application\Transaction\TransactionManagerInterface::class)
                    : null
            );
        });

        $this->container->singleton(CategoryQueryService::class, function () {
            return new CategoryQueryService(
                $this->container->get(\App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface::class),
                $this->container->get(\App\Modules\Forum\Domain\Repository\CategoryAccessRepositoryInterface::class)
            );
        });

        $this->container->singleton(CategoryImageUploaderInterface::class, function () {
            return new LocalCategoryImageUploader();
        });

        $this->container->singleton(CategorySeoWriterInterface::class, function () {
            return new NullCategorySeoWriter();
        });

        $this->container->singleton(BadgeCommandService::class, function () {
            return new BadgeCommandService(
                $this->container->get(\App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface::class),
                $this->container->get(Validator::class),
                $this->container->has(\App\Shared\Application\Transaction\TransactionManagerInterface::class)
                    ? $this->container->get(\App\Shared\Application\Transaction\TransactionManagerInterface::class)
                    : null
            );
        });

        $this->container->singleton(BadgeQueryService::class, function () {
            return new BadgeQueryService(
                $this->container->get(\App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface::class)
            );
        });

        $this->container->singleton(\App\Application\Admin\Topics\TopicCommandService::class, function () {
            return new \App\Application\Admin\Topics\TopicCommandService(
                $this->container->get(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class),
                $this->container->get(\App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface::class),
                $this->container->has(\App\Shared\Application\Transaction\TransactionManagerInterface::class)
                    ? $this->container->get(\App\Shared\Application\Transaction\TransactionManagerInterface::class)
                    : null
            );
        });

        $this->container->singleton(\App\Application\Admin\Topics\TopicQueryService::class, function () {
            return new \App\Application\Admin\Topics\TopicQueryService(
                $this->container->get(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class),
                $this->container->get(\App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface::class),
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class),
                $this->container->get(\App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface::class),
                $this->container->get(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class)
            );
        });

        $this->container->singleton(\App\Application\Admin\Tags\TagCommandService::class, function () {
            return new \App\Application\Admin\Tags\TagCommandService(
                $this->container->get(\App\Modules\Forum\Domain\Repository\TagRepositoryInterface::class),
                $this->container->has(\App\Shared\Application\Transaction\TransactionManagerInterface::class)
                    ? $this->container->get(\App\Shared\Application\Transaction\TransactionManagerInterface::class)
                    : null
            );
        });

        $this->container->singleton(\App\Application\Admin\Tags\TagQueryService::class, function () {
            return new \App\Application\Admin\Tags\TagQueryService(
                $this->container->get(\App\Modules\Forum\Domain\Repository\TagRepositoryInterface::class)
            );
        });

        $this->container->singleton(\App\Application\Admin\Polls\PollCommandService::class, function () {
            return new \App\Application\Admin\Polls\PollCommandService(
                $this->container->get(\App\Modules\Forum\Domain\Repository\PollRepositoryInterface::class),
                $this->container->get(\App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface::class),
                $this->container->has(\App\Shared\Application\Transaction\TransactionManagerInterface::class)
                    ? $this->container->get(\App\Shared\Application\Transaction\TransactionManagerInterface::class)
                    : null
            );
        });

        $this->container->singleton(\App\Application\Admin\Polls\PollQueryService::class, function () {
            return new \App\Application\Admin\Polls\PollQueryService(
                $this->container->get(\App\Modules\Forum\Domain\Repository\PollRepositoryInterface::class),
                $this->container->get(\App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface::class)
            );
        });

        $this->container->singleton(\App\Application\Admin\PostRevisions\PostRevisionService::class, function () {
            return new \App\Application\Admin\PostRevisions\PostRevisionService(
                $this->container->get(\App\Modules\Forum\Domain\Repository\PostRevisionRepositoryInterface::class),
                $this->container->get(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class),
                $this->container->get(Translator::class),
                $this->container->has(\App\Shared\Application\Transaction\TransactionManagerInterface::class)
                    ? $this->container->get(\App\Shared\Application\Transaction\TransactionManagerInterface::class)
                    : null
            );
        });

        $this->container->singleton(\App\Application\Admin\Roles\RoleCommandService::class, function () {
            return new \App\Application\Admin\Roles\RoleCommandService(
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface::class),
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\RolePermissionRepositoryInterface::class),
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\PermissionRepositoryInterface::class),
                $this->container->has(\App\Shared\Application\Transaction\TransactionManagerInterface::class)
                    ? $this->container->get(\App\Shared\Application\Transaction\TransactionManagerInterface::class)
                    : null
            );
        });

        $this->container->singleton(\App\Application\Admin\Roles\RoleQueryService::class, function () {
            return new \App\Application\Admin\Roles\RoleQueryService(
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface::class),
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\RolePermissionRepositoryInterface::class),
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\PermissionRepositoryInterface::class),
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class)
            );
        });

        $this->container->singleton(\App\Application\Admin\Members\MemberCommandService::class, function () {
            return new \App\Application\Admin\Members\MemberCommandService(
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class),
                $this->container->has(\App\Shared\Application\Transaction\TransactionManagerInterface::class)
                    ? $this->container->get(\App\Shared\Application\Transaction\TransactionManagerInterface::class)
                    : null
            );
        });

        $this->container->singleton(\App\Application\Admin\Members\MemberQueryService::class, function () {
            return new \App\Application\Admin\Members\MemberQueryService(
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class),
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface::class)
            );
        });

        $this->container->singleton(\App\Application\Feed\FeedQueryPortInterface::class, function () {
            return new \App\Infrastructure\Persistence\DatabaseFeedQueryPort($this->container->get(Connection::class));
        });
        $this->container->singleton(\App\Modules\Discovery\Application\Port\FeedQueryPortInterface::class, function () {
            return $this->container->get(\App\Application\Feed\FeedQueryPortInterface::class);
        });

        $this->container->singleton(\App\Application\Gamification\LeaderboardQueryPortInterface::class, function () {
            return new \App\Infrastructure\Persistence\DatabaseLeaderboardQueryPort($this->container->get(Connection::class));
        });
        $this->container->singleton(\App\Modules\Engagement\Application\Port\LeaderboardQueryPortInterface::class, function () {
            return $this->container->get(\App\Application\Gamification\LeaderboardQueryPortInterface::class);
        });

        $this->container->singleton(\App\Application\Notifications\NotificationQueryPortInterface::class, function () {
            return new \App\Infrastructure\Persistence\DatabaseNotificationQueryPort($this->container->get(Connection::class));
        });
        $this->container->singleton(\App\Modules\Messaging\Application\Port\NotificationQueryPortInterface::class, function () {
            return $this->container->get(\App\Application\Notifications\NotificationQueryPortInterface::class);
        });

        $this->container->singleton(\App\Application\Notifications\NotificationCommandPortInterface::class, function () {
            return new \App\Infrastructure\Persistence\DatabaseNotificationCommandPort($this->container->get(Connection::class));
        });
        $this->container->singleton(\App\Modules\Messaging\Application\Port\NotificationCommandPortInterface::class, function () {
            return $this->container->get(\App\Application\Notifications\NotificationCommandPortInterface::class);
        });

        $this->registerForumRepositories();
        $this->registerIdentityRepositories();
        $this->registerEngagementRepositories();
        $this->registerMessagingRepositories();
        $this->registerExperienceRepositories();
        $this->registerOperationsRepositories();
        $this->registerModerationRepositories();

        $this->container->singleton(PostReactionApiController::class, function () {
            return new PostReactionApiController(
                $this->container->get(LegacyPostReactionRepositoryInterface::class),
                $this->container->get(Translator::class),
                $this->container->has(\App\Shared\Application\Bus\CommandBusInterface::class)
                    ? $this->container->get(\App\Shared\Application\Bus\CommandBusInterface::class)
                    : null,
                $this->container->has(\App\Application\Contracts\RealtimeStreamProviderInterface::class)
                    ? $this->container->get(\App\Application\Contracts\RealtimeStreamProviderInterface::class)
                    : null,
                $this->container->has(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class)
                    ? $this->container->get(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class)
                    : null
            );
        });
    }

    private function registerForumRepositories(): void
    {
        $this->container->singleton(CategoryRepositoryInterface::class, function () {
            return new EntityManagerCategoryRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyCategoryRepositoryInterface::class, function () {
            return $this->container->get(CategoryRepositoryInterface::class);
        });

        $this->container->singleton(CategoryAccessRepositoryInterface::class, function () {
            return new DatabaseCategoryAccessRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyCategoryAccessRepositoryInterface::class, function () {
            return $this->container->get(CategoryAccessRepositoryInterface::class);
        });

        $this->container->singleton(ThreadRepositoryInterface::class, function () {
            return new EntityManagerThreadRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyThreadRepositoryInterface::class, function () {
            return $this->container->get(ThreadRepositoryInterface::class);
        });

        $this->container->singleton(PostRepositoryInterface::class, function () {
            return new EntityManagerPostRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyPostRepositoryInterface::class, function () {
            return $this->container->get(PostRepositoryInterface::class);
        });

        $this->container->singleton(PostRevisionRepositoryInterface::class, function () {
            return new DatabasePostRevisionRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyPostRevisionRepositoryInterface::class, function () {
            return $this->container->get(PostRevisionRepositoryInterface::class);
        });

        $this->container->singleton(ThreadTagRepositoryInterface::class, function () {
            return new DatabaseThreadTagRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyThreadTagRepositoryInterface::class, function () {
            return $this->container->get(ThreadTagRepositoryInterface::class);
        });

        $this->container->singleton(TagRepositoryInterface::class, function () {
            return new EntityManagerTagRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyTagRepositoryInterface::class, function () {
            return $this->container->get(TagRepositoryInterface::class);
        });

        $this->container->singleton(ThreadPrefixRepositoryInterface::class, function () {
            return new EntityManagerThreadPrefixRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyThreadPrefixRepositoryInterface::class, function () {
            return $this->container->get(ThreadPrefixRepositoryInterface::class);
        });

        $this->container->singleton(PollRepositoryInterface::class, function () {
            return new EntityManagerPollRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyPollRepositoryInterface::class, function () {
            return $this->container->get(PollRepositoryInterface::class);
        });

        $this->container->singleton(PollOptionRepositoryInterface::class, function () {
            return new EntityManagerPollOptionRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyPollOptionRepositoryInterface::class, function () {
            return $this->container->get(PollOptionRepositoryInterface::class);
        });

        $this->container->singleton(TopicDraftRepositoryInterface::class, function () {
            return new DatabaseTopicDraftRepository($this->container->get(EntityStoreInterface::class));
        });
    }

    private function registerIdentityRepositories(): void
    {
        $this->container->singleton(UserRepositoryInterface::class, function () {
            return new EntityManagerUserRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyUserRepositoryInterface::class, function () {
            return $this->container->get(UserRepositoryInterface::class);
        });

        $this->container->singleton(RoleRepositoryInterface::class, function () {
            return new EntityManagerRoleRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyRoleRepositoryInterface::class, function () {
            return $this->container->get(RoleRepositoryInterface::class);
        });

        $this->container->singleton(PermissionRepositoryInterface::class, function () {
            return new EntityManagerPermissionRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyPermissionRepositoryInterface::class, function () {
            return $this->container->get(PermissionRepositoryInterface::class);
        });

        $this->container->singleton(RolePermissionRepositoryInterface::class, function () {
            return new DatabaseRolePermissionRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyRolePermissionRepositoryInterface::class, function () {
            return $this->container->get(RolePermissionRepositoryInterface::class);
        });

        $this->container->singleton(OAuthIdentityRepositoryInterface::class, function () {
            return new EntityOAuthIdentityRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyOAuthIdentityRepositoryInterface::class, function () {
            return $this->container->get(OAuthIdentityRepositoryInterface::class);
        });

        $this->container->singleton(PasswordResetRepositoryInterface::class, function () {
            return new DatabasePasswordResetRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyPasswordResetRepositoryInterface::class, function () {
            return $this->container->get(PasswordResetRepositoryInterface::class);
        });

        $this->container->singleton(RecoveryCodeRepositoryInterface::class, function () {
            return new DatabaseRecoveryCodeRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyRecoveryCodeRepositoryInterface::class, function () {
            return $this->container->get(RecoveryCodeRepositoryInterface::class);
        });

        $this->container->singleton(UserSessionRepositoryInterface::class, function () {
            return new DatabaseUserSessionRepository($this->container->get(Connection::class));
        });
        $this->container->singleton(LegacyUserSessionRepositoryInterface::class, function () {
            return $this->container->get(UserSessionRepositoryInterface::class);
        });

        $this->container->singleton(TokenRepositoryInterface::class, function () {
            return new EntityManagerTokenRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(TenantRepositoryInterface::class, function () {
            return new EntityManagerTenantRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyTenantRepositoryInterface::class, function () {
            return $this->container->get(TenantRepositoryInterface::class);
        });

        $this->container->singleton(TenantMembershipRepositoryInterface::class, function () {
            return new EntityManagerTenantMembershipRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyTenantMembershipRepositoryInterface::class, function () {
            return $this->container->get(TenantMembershipRepositoryInterface::class);
        });

        $this->container->singleton(TwoFactorAuthRepositoryInterface::class, function () {
            return new DatabaseTwoFactorAuthRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(LoginSecurityRepositoryInterface::class, function () {
            return new DatabaseLoginSecurityRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(HoneypotRepositoryInterface::class, function () {
            return new DatabaseHoneypotRepository($this->container->get(EntityStoreInterface::class));
        });
    }

    private function registerEngagementRepositories(): void
    {
        $this->container->singleton(VoteRepositoryInterface::class, function () {
            return new DatabaseVoteRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyVoteRepositoryInterface::class, function () {
            return $this->container->get(VoteRepositoryInterface::class);
        });

        $this->container->singleton(BadgeRepositoryInterface::class, function () {
            return new EntityManagerBadgeRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyBadgeRepositoryInterface::class, function () {
            return $this->container->get(BadgeRepositoryInterface::class);
        });

        $this->container->singleton(UserBadgeRepositoryInterface::class, function () {
            return new DatabaseUserBadgeRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyUserBadgeRepositoryInterface::class, function () {
            return $this->container->get(UserBadgeRepositoryInterface::class);
        });

        $this->container->singleton(PostReactionRepositoryInterface::class, function () {
            return new DatabasePostReactionRepository(
                $this->container->get(Connection::class),
                $this->container->get(ClockInterface::class)
            );
        });
        $this->container->singleton(LegacyPostReactionRepositoryInterface::class, function () {
            return $this->container->get(PostReactionRepositoryInterface::class);
        });

        $this->container->singleton(QuestRepositoryInterface::class, function () {
            return new DatabaseQuestRepository($this->container->get(Connection::class));
        });
        $this->container->singleton(LegacyQuestRepositoryInterface::class, function () {
            return $this->container->get(QuestRepositoryInterface::class);
        });

        $this->container->singleton(QuestProgressRepositoryInterface::class, function () {
            return new DatabaseQuestProgressRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyQuestProgressRepositoryInterface::class, function () {
            return $this->container->get(QuestProgressRepositoryInterface::class);
        });

        $this->container->singleton(StreakRepositoryInterface::class, function () {
            return new DatabaseStreakRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyStreakRepositoryInterface::class, function () {
            return $this->container->get(StreakRepositoryInterface::class);
        });

        $this->container->singleton(ShopRepositoryInterface::class, function () {
            return new DatabaseShopRepository($this->container->get(Connection::class));
        });
        $this->container->singleton(LegacyShopRepositoryInterface::class, function () {
            return $this->container->get(ShopRepositoryInterface::class);
        });

        $this->container->singleton(PurchaseRepositoryInterface::class, function () {
            return new DatabasePurchaseRepository($this->container->get(Connection::class));
        });
        $this->container->singleton(LegacyPurchaseRepositoryInterface::class, function () {
            return $this->container->get(PurchaseRepositoryInterface::class);
        });

        $this->container->singleton(UserBlockRepositoryInterface::class, function () {
            return new DatabaseUserBlockRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(\App\Domain\Repositories\UserBlockRepositoryInterface::class, function () {
            return $this->container->get(UserBlockRepositoryInterface::class);
        });
        $this->container->singleton(\App\Modules\Moderation\Domain\Repository\UserBlockRepositoryInterface::class, function () {
            return $this->container->get(UserBlockRepositoryInterface::class);
        });

        $this->container->singleton(BookmarkRepositoryInterface::class, function () {
            return new EntityManagerBookmarkRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(SubscriptionRepositoryInterface::class, function () {
            return new EntityManagerSubscriptionRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(ReadPositionRepositoryInterface::class, function () {
            return new EntityManagerReadPositionRepository($this->container->get(EntityStoreInterface::class));
        });
    }

    private function registerMessagingRepositories(): void
    {
        $this->container->singleton(ConversationRepositoryInterface::class, function () {
            return new EntityManagerConversationRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyConversationRepositoryInterface::class, function () {
            return $this->container->get(ConversationRepositoryInterface::class);
        });

        $this->container->singleton(ConversationMessageRepositoryInterface::class, function () {
            return new DatabaseConversationMessageRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyConversationMessageRepositoryInterface::class, function () {
            return $this->container->get(ConversationMessageRepositoryInterface::class);
        });

        $this->container->singleton(NotificationRepositoryInterface::class, function () {
            return new EntityManagerNotificationRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyNotificationRepositoryInterface::class, function () {
            return $this->container->get(NotificationRepositoryInterface::class);
        });

        $this->container->singleton(NotificationPreferenceRepositoryInterface::class, function () {
            return new DatabaseNotificationPreferenceRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyNotificationPreferenceRepositoryInterface::class, function () {
            return $this->container->get(NotificationPreferenceRepositoryInterface::class);
        });

        $this->container->singleton(DigestDeliveryRepositoryInterface::class, function () {
            return new DatabaseDigestDeliveryRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyDigestDeliveryRepositoryInterface::class, function () {
            return $this->container->get(DigestDeliveryRepositoryInterface::class);
        });

        $this->container->singleton(DirectMessageRepositoryInterface::class, function () {
            return new DatabaseDirectMessageRepository($this->container->get(Connection::class));
        });

        $this->container->singleton(NewsletterRepositoryInterface::class, function () {
            return new DatabaseNewsletterRepository($this->container->get(EntityStoreInterface::class));
        });
    }

    private function registerExperienceRepositories(): void
    {
        $this->container->singleton(PageLayoutRepositoryInterface::class, function () {
            return new DatabasePageLayoutRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyPageLayoutRepositoryInterface::class, function () {
            return $this->container->get(PageLayoutRepositoryInterface::class);
        });

        $this->container->singleton(LayoutRevisionRepositoryInterface::class, function () {
            return $this->container->get(PageLayoutRepositoryInterface::class);
        });
        $this->container->singleton(LegacyLayoutRevisionRepositoryInterface::class, function () {
            return $this->container->get(PageLayoutRepositoryInterface::class);
        });

        $this->container->singleton(ThemeCustomizationRepositoryInterface::class, function () {
            return new DatabaseThemeCustomizationRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyThemeCustomizationRepositoryInterface::class, function () {
            return $this->container->get(ThemeCustomizationRepositoryInterface::class);
        });

        $this->container->singleton(TranslationOverrideRepositoryInterface::class, function () {
            return new DatabaseTranslationOverrideRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(UserThemePreferenceRepositoryInterface::class, function () {
            return new DatabaseUserThemePreferenceRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(\App\View\ThemeManager::class, function () {
            return new \App\View\ThemeManager();
        });
        $this->container->singleton(\App\View\ThemeCustomizer::class, function () {
            return new \App\View\ThemeCustomizer(
                $this->container->has(\App\Modules\Experience\Domain\Repository\ThemeCustomizationRepositoryInterface::class)
                    ? $this->container->get(\App\Modules\Experience\Domain\Repository\ThemeCustomizationRepositoryInterface::class)
                    : null
            );
        });

        $this->container->singleton(SeoMetadataRepositoryInterface::class, function () {
            return new DatabaseSeoMetadataRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacySeoMetadataRepositoryInterface::class, function () {
            return $this->container->get(SeoMetadataRepositoryInterface::class);
        });

        $this->container->singleton(AttachmentRepositoryInterface::class, function () {
            return new DatabaseAttachmentRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyAttachmentRepositoryInterface::class, function () {
            return $this->container->get(AttachmentRepositoryInterface::class);
        });

        $this->container->singleton(ProfileDecorationRepositoryInterface::class, function () {
            return new DatabaseProfileDecorationRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(CustomPageRepositoryInterface::class, function () {
            return new DatabaseCustomPageRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(\App\Plugins\PageBuilderPlugin\Repositories\CustomPageRepositoryInterface::class, function () {
            return $this->container->get(CustomPageRepositoryInterface::class);
        });

        $this->container->singleton(MalProfileRepositoryInterface::class, function () {
            return new DatabaseMalProfileRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(\App\Plugins\MyAnimeListPlugin\Repositories\MalProfileRepositoryInterface::class, function () {
            return $this->container->get(MalProfileRepositoryInterface::class);
        });
    }

    private function registerOperationsRepositories(): void
    {
        $this->container->singleton(AuditLogRepositoryInterface::class, function () {
            return new EntityManagerAuditLogRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyAuditLogRepositoryInterface::class, function () {
            return $this->container->get(AuditLogRepositoryInterface::class);
        });

        $this->container->singleton(FailedJobRepositoryInterface::class, function () {
            return new EntityFailedJobRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyFailedJobRepositoryInterface::class, function () {
            return $this->container->get(FailedJobRepositoryInterface::class);
        });

        $this->container->singleton(WebhookDeliveryRepositoryInterface::class, function () {
            return new DatabaseWebhookDeliveryRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyWebhookDeliveryRepositoryInterface::class, function () {
            return $this->container->get(WebhookDeliveryRepositoryInterface::class);
        });

        $this->container->singleton(WebhookRepositoryInterface::class, function () {
            return new DatabaseWebhookRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyWebhookRepositoryInterface::class, function () {
            return $this->container->get(WebhookRepositoryInterface::class);
        });

        $this->container->singleton(AnnouncementRepositoryInterface::class, function () {
            return new DatabaseAnnouncementRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(FirewallRepositoryInterface::class, function () {
            return new DatabaseFirewallRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(SettingsRepositoryInterface::class, function () {
            return new EntityManagerSettingsRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacySettingsRepositoryInterface::class, function () {
            return $this->container->get(SettingsRepositoryInterface::class);
        });

        $this->container->singleton(OutboxRepositoryInterface::class, function () {
            return new DatabaseOutboxRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyOutboxRepositoryInterface::class, function () {
            return $this->container->get(OutboxRepositoryInterface::class);
        });
    }

    private function registerModerationRepositories(): void
    {
        $this->container->singleton(ReportRepositoryInterface::class, function () {
            return new EntityReportRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyReportRepositoryInterface::class, function () {
            return $this->container->get(ReportRepositoryInterface::class);
        });

        $this->container->singleton(WarningReasonRepositoryInterface::class, function () {
            return new DatabaseWarningReasonRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyWarningReasonRepositoryInterface::class, function () {
            return $this->container->get(WarningReasonRepositoryInterface::class);
        });

        $this->container->singleton(WarningRepositoryInterface::class, function () {
            return new DatabaseWarningRepository($this->container->get(EntityStoreInterface::class));
        });
        $this->container->singleton(LegacyWarningRepositoryInterface::class, function () {
            return $this->container->get(WarningRepositoryInterface::class);
        });
    }

    public function boot(): void
    {
    }
}
