<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Operations\Domain\Repository\AuditLogRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface;
use App\Domain\Repositories\BookmarkRepositoryInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\ConversationRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\PermissionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Domain\Repositories\QueueRepositoryInterface;
use App\Domain\Repositories\RepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface;
use App\Domain\Repositories\SubscriptionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\TagRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Domain\Repositories\TokenRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\VoteRepositoryInterface;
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
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerTokenRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Infrastructure\Persistence\EntityManagerVoteRepository;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class RepositoryInterfaceContractTest extends TestCase
{
    private const INTERFACE_IMPLEMENTATION_MAP = [
        RoleRepositoryInterface::class => EntityManagerRoleRepository::class,
        PermissionRepositoryInterface::class => EntityManagerPermissionRepository::class,
        CategoryRepositoryInterface::class => EntityManagerCategoryRepository::class,
        ThreadRepositoryInterface::class => EntityManagerThreadRepository::class,
        PostRepositoryInterface::class => EntityManagerPostRepository::class,
        UserRepositoryInterface::class => EntityManagerUserRepository::class,
        ConversationRepositoryInterface::class => EntityManagerConversationRepository::class,
        TokenRepositoryInterface::class => EntityManagerTokenRepository::class,
        AuditLogRepositoryInterface::class => EntityManagerAuditLogRepository::class,
        SettingsRepositoryInterface::class => EntityManagerSettingsRepository::class,
        BadgeRepositoryInterface::class => EntityManagerBadgeRepository::class,
        TagRepositoryInterface::class => EntityManagerTagRepository::class,
        VoteRepositoryInterface::class => EntityManagerVoteRepository::class,
        BookmarkRepositoryInterface::class => EntityManagerBookmarkRepository::class,
        SubscriptionRepositoryInterface::class => EntityManagerSubscriptionRepository::class,
        NotificationRepositoryInterface::class => EntityManagerNotificationRepository::class,
    ];

    public function testEveryDomainRepositoryInterfaceHasImplementation(): void
    {
        foreach (self::INTERFACE_IMPLEMENTATION_MAP as $interface => $implementation) {
            $this->assertTrue(
                class_exists($implementation),
                "{$implementation} " . __('errors.class_not_found')
            );
            $this->assertTrue(
                is_subclass_of($implementation, $interface) || (new ReflectionClass($implementation))->implementsInterface($interface),
                "{$implementation} " . __('errors.interface_not_implemented') . " {$interface}"
            );
        }
    }

    public function testBaseRepositoryMethodsExistOnAllImplementations(): void
    {
        $baseMethods = ['find', 'findAll', 'findBy', 'save', 'delete'];

        foreach (self::INTERFACE_IMPLEMENTATION_MAP as $interface => $implementation) {
            if (!is_subclass_of($interface, RepositoryInterface::class)) {
                continue;
            }
            $reflection = new ReflectionClass($implementation);
            foreach ($baseMethods as $method) {
                $this->assertTrue(
                    $reflection->hasMethod($method),
                    "{$implementation} " . __('errors.method_missing') . " {$method}"
                );
            }
        }
    }

    public function testRoleRepositoryInterfaceHasDomainMethods(): void
    {
        $reflection = new ReflectionClass(RoleRepositoryInterface::class);
        $this->assertTrue($reflection->hasMethod('findByCode'));
        $this->assertTrue($reflection->hasMethod('findSystemRoles'));
        $this->assertTrue($reflection->hasMethod('findDefaultRole'));
    }

    public function testPermissionRepositoryInterfaceHasDomainMethods(): void
    {
        $reflection = new ReflectionClass(PermissionRepositoryInterface::class);
        $this->assertTrue($reflection->hasMethod('findBySlug'));
        $this->assertTrue($reflection->hasMethod('findByRole'));
    }

    public function testTagRepositoryInterfaceHasDomainMethods(): void
    {
        $reflection = new ReflectionClass(TagRepositoryInterface::class);
        $this->assertTrue($reflection->hasMethod('findBySlug'));
        $this->assertTrue($reflection->hasMethod('findPopular'));
    }

    public function testVoteRepositoryInterfaceHasDomainMethods(): void
    {
        $reflection = new ReflectionClass(VoteRepositoryInterface::class);
        $this->assertTrue($reflection->hasMethod('findByUserAndTarget'));
        $this->assertTrue($reflection->hasMethod('sumByTarget'));
    }

    public function testTokenRepositoryInterfaceHasDomainMethods(): void
    {
        $reflection = new ReflectionClass(TokenRepositoryInterface::class);
        $this->assertTrue($reflection->hasMethod('findByTokenHash'));
        $this->assertTrue($reflection->hasMethod('findActiveByUser'));
        $this->assertTrue($reflection->hasMethod('revokeAllForUser'));
    }

    public function testNotificationRepositoryInterfaceHasDomainMethods(): void
    {
        $reflection = new ReflectionClass(NotificationRepositoryInterface::class);
        $this->assertTrue($reflection->hasMethod('findUnreadByUser'));
        $this->assertTrue($reflection->hasMethod('markAsRead'));
        $this->assertTrue($reflection->hasMethod('markAllAsReadForUser'));
        $this->assertTrue($reflection->hasMethod('countUnreadByUser'));
    }

    public function testBookmarkRepositoryInterfaceHasDomainMethods(): void
    {
        $reflection = new ReflectionClass(BookmarkRepositoryInterface::class);
        $this->assertTrue($reflection->hasMethod('findByUser'));
        $this->assertTrue($reflection->hasMethod('existsForUser'));
    }

    public function testSubscriptionRepositoryInterfaceHasDomainMethods(): void
    {
        $reflection = new ReflectionClass(SubscriptionRepositoryInterface::class);
        $this->assertTrue($reflection->hasMethod('findByUser'));
        $this->assertTrue($reflection->hasMethod('existsForUser'));
        $this->assertTrue($reflection->hasMethod('subscribersOfThread'));
    }

    public function testSettingsRepositoryInterfaceHasDomainMethods(): void
    {
        $reflection = new ReflectionClass(SettingsRepositoryInterface::class);
        $this->assertTrue($reflection->hasMethod('findByKey'));
        $this->assertTrue($reflection->hasMethod('upsert'));
        $this->assertTrue($reflection->hasMethod('allAsMap'));
    }

    public function testAuditLogRepositoryInterfaceHasDomainMethods(): void
    {
        $reflection = new ReflectionClass(AuditLogRepositoryInterface::class);
        $this->assertTrue($reflection->hasMethod('findByUser'));
        $this->assertTrue($reflection->hasMethod('findByEntity'));
        $this->assertTrue($reflection->hasMethod('countAll'));
    }

    public function testConversationRepositoryInterfaceHasDomainMethods(): void
    {
        $reflection = new ReflectionClass(ConversationRepositoryInterface::class);
        $this->assertTrue($reflection->hasMethod('findByUser'));
        $this->assertTrue($reflection->hasMethod('findByParticipants'));
    }

    public function testQueueRepositoryInterfaceHasOperationalMethods(): void
    {
        $reflection = new ReflectionClass(QueueRepositoryInterface::class);
        $this->assertTrue($reflection->hasMethod('countPending'));
        $this->assertTrue($reflection->hasMethod('countFailed'));
        $this->assertTrue($reflection->hasMethod('recentFailed'));
        $this->assertTrue($reflection->hasMethod('deleteFailed'));
        $this->assertTrue($reflection->hasMethod('purgeQueue'));
    }

    public function testBadgeRepositoryInterfaceHasDomainMethods(): void
    {
        $reflection = new ReflectionClass(BadgeRepositoryInterface::class);
        $this->assertTrue($reflection->hasMethod('findByMinReputation'));
        $this->assertTrue($reflection->hasMethod('findByUser'));
    }

    public function testImplementationCount(): void
    {
        $this->assertCount(16, self::INTERFACE_IMPLEMENTATION_MAP);
    }
}
