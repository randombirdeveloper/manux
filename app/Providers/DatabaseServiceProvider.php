<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Admin\Categories\CategoryCommandService;
use App\Application\Admin\Categories\CategoryImageUploaderInterface;
use App\Application\Admin\Categories\CategorySeoWriterInterface;
use App\Application\Admin\Badges\BadgeCommandService;
use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\FailedJobRepositoryInterface;
use App\Application\Contracts\PageLayoutRepositoryInterface;
use App\Application\Contracts\OAuthIdentityRepositoryInterface;
use App\Application\Contracts\ReportRepositoryInterface;
use App\Application\Contracts\ThemeCustomizationRepositoryInterface;
use App\Core\ServiceProvider;
use App\Cqrs\Queries\Admin\CategoryQueryService;
use App\Cqrs\Queries\Admin\BadgeQueryService;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Repositories\AuditLogRepositoryInterface;
use App\Domain\Repositories\BadgeRepositoryInterface;
use App\Domain\Repositories\BookmarkRepositoryInterface;
use App\Domain\Repositories\CategoryRepositoryInterface;
use App\Domain\Repositories\ConversationRepositoryInterface;
use App\Domain\Repositories\NotificationRepositoryInterface;
use App\Domain\Repositories\PermissionRepositoryInterface;
use App\Domain\Repositories\PostRepositoryInterface;
use App\Domain\Repositories\RoleRepositoryInterface;
use App\Domain\Repositories\SettingsRepositoryInterface;
use App\Domain\Repositories\SubscriptionRepositoryInterface;
use App\Domain\Repositories\TagRepositoryInterface;
use App\Domain\Repositories\ThreadPrefixRepositoryInterface;
use App\Domain\Repositories\ThreadRepositoryInterface;
use App\Domain\Repositories\TokenRepositoryInterface;
use App\Domain\Repositories\VoteRepositoryInterface;
use App\Infrastructure\Persistence\EntityFailedJobRepository;
use App\Infrastructure\Persistence\EntityManagerAuditLogRepository;
use App\Infrastructure\Persistence\EntityManagerBadgeRepository;
use App\Infrastructure\Persistence\EntityManagerBookmarkRepository;
use App\Infrastructure\Persistence\EntityManagerCategoryRepository;
use App\Infrastructure\Persistence\EntityManagerConversationRepository;
use App\Infrastructure\Persistence\EntityManagerNotificationRepository;
use App\Infrastructure\Persistence\EntityManagerPermissionRepository;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerRoleRepository;
use App\Infrastructure\Persistence\EntityManagerSettingsRepository;
use App\Infrastructure\Persistence\EntityManagerSubscriptionRepository;
use App\Infrastructure\Persistence\EntityManagerTagRepository;
use App\Infrastructure\Persistence\EntityManagerThreadPrefixRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerTokenRepository;
use App\Infrastructure\Persistence\EntityManagerVoteRepository;
use App\Infrastructure\Persistence\EntityOAuthIdentityRepository;
use App\Infrastructure\Persistence\EntityReportRepository;
use App\Infrastructure\Services\LocalCategoryImageUploader;
use App\Infrastructure\Services\NullCategorySeoWriter;
use App\View\PageBuilder\LayoutManager;
use App\View\ThemeCustomizer;
use App\Domain\Repositories\PostReactionRepositoryInterface;
use App\Domain\Repositories\TenantMembershipRepositoryInterface;
use App\Domain\Repositories\TenantRepositoryInterface;
use App\Http\Controllers\Api\V1\PostReactionApiController;
use App\I18n\Translator;
use App\Infrastructure\Persistence\DatabasePostReactionRepository;
use App\Infrastructure\Persistence\EntityManagerTenantMembershipRepository;
use App\Infrastructure\Persistence\EntityManagerTenantRepository;
use App\Validation\Validator;

class DatabaseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(Connection::class, function () {
            $config = require __DIR__ . '/../../config/database.php';
            $default = $config['default'] ?? 'mariadb';
            $connConfig = $config['connections'][$default] ?? ($config['connections']['mariadb'] ?? []);
            return new Connection($connConfig);
        });

        $this->container->singleton(EntityManager::class, function () {
            $connection = $this->container->get(Connection::class);
            return new EntityManager($connection);
        });

        $this->container->singleton(EntityStoreInterface::class, function () {
            return $this->container->get(EntityManager::class);
        });

        $this->container->singleton(\App\Application\Contracts\BackupManagerInterface::class, function () {
            return new \App\Infrastructure\Services\BackupManager();
        });

        $this->container->singleton(\App\Application\Contracts\DiffRendererInterface::class, function () {
            return new \App\Infrastructure\Services\DiffRenderer();
        });

        $this->container->singleton(PageLayoutRepositoryInterface::class, function () {
            return new LayoutManager($this->container->get(Connection::class));
        });

        $this->container->singleton(ThemeCustomizationRepositoryInterface::class, function () {
            return new ThemeCustomizer($this->container->get(Connection::class));
        });

        $this->container->singleton(ReportRepositoryInterface::class, function () {
            return new EntityReportRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(FailedJobRepositoryInterface::class, function () {
            return new EntityFailedJobRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(OAuthIdentityRepositoryInterface::class, function () {
            return new EntityOAuthIdentityRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(CategoryCommandService::class, function () {
            return new CategoryCommandService($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(CategoryQueryService::class, function () {
            return new CategoryQueryService($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(CategoryImageUploaderInterface::class, function () {
            return new LocalCategoryImageUploader();
        });

        $this->container->singleton(CategorySeoWriterInterface::class, function () {
            return new NullCategorySeoWriter();
        });

        $this->container->singleton(BadgeCommandService::class, function () {
            $entities = $this->container->get(EntityStoreInterface::class);
            return new BadgeCommandService($entities, new Validator($entities));
        });

        $this->container->singleton(BadgeQueryService::class, function () {
            return new BadgeQueryService($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(\App\Application\Admin\Roles\RoleCommandService::class, function () {
            return new \App\Application\Admin\Roles\RoleCommandService($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(\App\Application\Admin\Roles\RoleQueryService::class, function () {
            return new \App\Application\Admin\Roles\RoleQueryService($this->container->get(EntityStoreInterface::class));
        });

        $this->registerDomainRepositories();
    }

    private function registerDomainRepositories(): void
    {
        $this->container->singleton(RoleRepositoryInterface::class, function () {
            return new EntityManagerRoleRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(PermissionRepositoryInterface::class, function () {
            return new EntityManagerPermissionRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(CategoryRepositoryInterface::class, function () {
            return new EntityManagerCategoryRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(ThreadRepositoryInterface::class, function () {
            return new EntityManagerThreadRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(PostRepositoryInterface::class, function () {
            return new EntityManagerPostRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(ConversationRepositoryInterface::class, function () {
            return new EntityManagerConversationRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(TokenRepositoryInterface::class, function () {
            return new EntityManagerTokenRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(AuditLogRepositoryInterface::class, function () {
            return new EntityManagerAuditLogRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(SettingsRepositoryInterface::class, function () {
            return new EntityManagerSettingsRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(BadgeRepositoryInterface::class, function () {
            return new EntityManagerBadgeRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(TagRepositoryInterface::class, function () {
            return new EntityManagerTagRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(VoteRepositoryInterface::class, function () {
            return new EntityManagerVoteRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(BookmarkRepositoryInterface::class, function () {
            return new EntityManagerBookmarkRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(SubscriptionRepositoryInterface::class, function () {
            return new EntityManagerSubscriptionRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(NotificationRepositoryInterface::class, function () {
            return new EntityManagerNotificationRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(ThreadPrefixRepositoryInterface::class, function () {
            return new EntityManagerThreadPrefixRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(\App\Application\Contracts\AuditReaderInterface::class, function () {
            return new \App\Infrastructure\Services\DefaultAuditReader($this->container->has(EntityStoreInterface::class) ? $this->container->get(EntityStoreInterface::class) : null);
        });

        $this->container->singleton(\App\Application\Contracts\InstantSearchProviderInterface::class, function () {
            return new \App\Infrastructure\Services\DefaultInstantSearchProvider(
                $this->container->has(\App\Search\SearchManager::class) ? $this->container->get(\App\Search\SearchManager::class) : null,
                $this->container->has(EntityStoreInterface::class) ? $this->container->get(EntityStoreInterface::class) : null
            );
        });

        $this->container->singleton(\App\Application\Contracts\BackupManagerInterface::class, function () {
            return new \App\Infrastructure\Services\BackupManager();
        });

        $this->container->singleton(\App\Application\Contracts\DiffRendererInterface::class, function () {
            return new \App\Infrastructure\Services\DiffRenderer();
        });

        $this->container->singleton(PostReactionRepositoryInterface::class, function () {
            return new DatabasePostReactionRepository($this->container->get(Connection::class));
        });

        $this->container->singleton(TenantRepositoryInterface::class, function () {
            return new EntityManagerTenantRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(TenantMembershipRepositoryInterface::class, function () {
            return new EntityManagerTenantMembershipRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(\App\Domain\Repositories\PollRepositoryInterface::class, function () {
            return new \App\Infrastructure\Persistence\EntityManagerPollRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(\App\Domain\Repositories\PollOptionRepositoryInterface::class, function () {
            return new \App\Infrastructure\Persistence\EntityManagerPollOptionRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(\App\Domain\Repositories\StreakRepositoryInterface::class, function () {
            return new \App\Infrastructure\Persistence\DatabaseStreakRepository($this->container->get(Connection::class));
        });

        $this->container->singleton(\App\Domain\Repositories\ShopRepositoryInterface::class, function () {
            return new \App\Infrastructure\Persistence\DatabaseShopRepository($this->container->get(Connection::class));
        });

        $this->container->singleton(\App\Domain\Repositories\PurchaseRepositoryInterface::class, function () {
            return new \App\Infrastructure\Persistence\DatabasePurchaseRepository($this->container->get(Connection::class));
        });

        $this->container->singleton(\App\Domain\Repositories\QuestRepositoryInterface::class, function () {
            return new \App\Infrastructure\Persistence\DatabaseQuestRepository($this->container->get(Connection::class));
        });

        $this->container->singleton(\App\Domain\Repositories\UserSessionRepositoryInterface::class, function () {
            return new \App\Infrastructure\Persistence\DatabaseUserSessionRepository($this->container->get(Connection::class));
        });

        $this->container->singleton(\App\Application\Feed\FeedQueryPortInterface::class, function () {
            return new \App\Infrastructure\Persistence\DatabaseFeedQueryPort($this->container->get(Connection::class));
        });

        $this->container->singleton(\App\Application\Gamification\LeaderboardQueryPortInterface::class, function () {
            return new \App\Infrastructure\Persistence\DatabaseLeaderboardQueryPort($this->container->get(Connection::class));
        });

        $this->container->singleton(\App\Application\Notifications\NotificationQueryPortInterface::class, function () {
            return new \App\Infrastructure\Persistence\DatabaseNotificationQueryPort($this->container->get(Connection::class));
        });

        $this->container->singleton(\App\Application\Notifications\NotificationCommandPortInterface::class, function () {
            return new \App\Infrastructure\Persistence\DatabaseNotificationCommandPort($this->container->get(Connection::class));
        });

        $this->container->singleton(PostReactionApiController::class, function () {
            return new PostReactionApiController(
                $this->container->get(PostReactionRepositoryInterface::class),
                $this->container->get(EntityStoreInterface::class),
                $this->container->get(Translator::class),
                $this->container->has(\App\Application\Contracts\RealtimeStreamProviderInterface::class)
                    ? $this->container->get(\App\Application\Contracts\RealtimeStreamProviderInterface::class)
                    : null
            );
        });
    }

    public function boot(): void
    {
    }
}
