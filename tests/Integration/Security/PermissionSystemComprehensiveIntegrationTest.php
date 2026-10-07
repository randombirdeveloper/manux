<?php

declare(strict_types=1);

namespace Tests\Integration\Security;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Auth\RbacEngine;
use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\User;
use App\Domain\Enums\SystemCapability;
use App\Domain\Enums\UserStatus;
use App\Infrastructure\Authorization\EntityManagerPrincipalAuthorization;
use App\Plugins\BlogPlugin\BlogPermission;
use App\Plugins\MediaLibraryPlugin\MediaLibraryPermission;
use App\Security\PermissionRegistry;
use App\Security\PermissionSynchronizer;
use PDO;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabaseLifecycle;

final class PermissionSystemComprehensiveIntegrationTest extends TestCase
{
    private ?Container $originalContainer = null;
    private Connection $connection;
    private EntityManager $em;
    private TestDatabaseLifecycle $lifecycle;
    private PrincipalAuthorizationInterface $auth;
    private PDO $pdo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalContainer = Container::getInstance();
        $this->lifecycle = new TestDatabaseLifecycle();
        $this->lifecycle->reset();

        $container = Container::getInstance() ?? new Container();
        Container::setInstance($container);

        $this->connection = $container->has(Connection::class) ? $container->get(Connection::class) : new Connection();
        $this->em = $container->has(EntityManager::class) ? $container->get(EntityManager::class) : new EntityManager($this->connection);
        $this->auth = $container->get(PrincipalAuthorizationInterface::class);
        $this->pdo = $this->connection->getPdo();
    }

    protected function tearDown(): void
    {
        if ($this->originalContainer !== null) {
            Container::setInstance($this->originalContainer);
        }
        $this->lifecycle->clean();
        parent::tearDown();
    }

    public function testRegistryCoreAndPluginCapabilitiesDiscovery(): void
    {
        $registry = PermissionRegistry::getInstance();
        $registry->registerEnum(BlogPermission::class, 'BlogPlugin');
        $registry->registerEnum(MediaLibraryPermission::class, 'MediaLibraryPlugin');

        $this->assertTrue($registry->has(SystemCapability::ADMIN_ACCESS));
        $this->assertTrue($registry->has(SystemCapability::THREAD_CREATE));
        $this->assertTrue($registry->has(SystemCapability::CATEGORY_MANAGE));

        $this->assertTrue($registry->has(BlogPermission::CREATE));
        $this->assertTrue($registry->has(MediaLibraryPermission::MEDIA_VIEW));
        $this->assertTrue($registry->has(MediaLibraryPermission::MEDIA_MANAGE));

        $this->assertSame('thread.manage', $registry->canonicalize('admin.topics'));
        $this->assertSame('category.create', $registry->canonicalize('admin.categories'));
        $this->assertSame('settings.view', $registry->canonicalize('admin.settings'));
        $this->assertSame('system.admin_access', $registry->canonicalize('admin.access'));

        $impliedByThreadManage = $registry->getImpliedPermissions('thread.manage');
        $this->assertContains('thread.edit_any', $impliedByThreadManage);
        $this->assertContains('thread.delete_any', $impliedByThreadManage);

        $implyingThreadEditAny = $registry->getImplyingPermissions('thread.edit_any');
        $this->assertContains('thread.manage', $implyingThreadEditAny);
    }

    public function testSynchronizerIdempotencyAndUnknownPermissionPreservation(): void
    {
        $synchronizer = new PermissionSynchronizer();
        $now = date('Y-m-d H:i:s');

        $report1 = $synchronizer->sync($this->pdo);
        $this->assertIsArray($report1->createdPermissions);
        $this->assertGreaterThanOrEqual(0, $report1->assignedRolePermissions);

        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM permissions WHERE slug = ?");
        $stmt->execute(['custom.unknown_feature']);
        if ((int)$stmt->fetchColumn() === 0) {
            $insert = $this->pdo->prepare("INSERT INTO permissions (name, slug, created_at, updated_at) VALUES (?, ?, ?, ?)");
            $insert->execute(['Custom Unknown', 'custom.unknown_feature', $now, $now]);
        }

        $report2 = $synchronizer->sync($this->pdo);
        $this->assertSame([], $report2->createdPermissions);
        $this->assertContains('custom.unknown_feature', $report2->unknownPermissions);

        $checkStmt = $this->pdo->query("SELECT COUNT(*) FROM permissions WHERE slug = 'custom.unknown_feature'");
        $this->assertSame(1, (int)$checkStmt->fetchColumn());
    }

    public function testSynchronizerLegacyAliasAssignmentMigration(): void
    {
        $synchronizer = new PermissionSynchronizer();
        $now = date('Y-m-d H:i:s');

        $stmt = $this->pdo->prepare("SELECT id FROM permissions WHERE slug = ?");
        $stmt->execute(['admin.topics']);
        $legacyPermId = $stmt->fetchColumn();
        if ($legacyPermId === false) {
            $insert = $this->pdo->prepare("INSERT INTO permissions (name, slug, created_at, updated_at) VALUES (?, ?, ?, ?)");
            $insert->execute(['Admin Topics Legacy', 'admin.topics', $now, $now]);
            $legacyPermId = (int)$this->pdo->lastInsertId();
        } else {
            $legacyPermId = (int)$legacyPermId;
        }

        $checkRolePerm = $this->pdo->prepare("SELECT COUNT(*) FROM role_permissions WHERE role_id = 3 AND permission_id = ?");
        $checkRolePerm->execute([$legacyPermId]);
        if ((int)$checkRolePerm->fetchColumn() === 0) {
            $this->pdo->exec("INSERT INTO role_permissions (role_id, permission_id) VALUES (3, {$legacyPermId})");
        }

        $report = $synchronizer->sync($this->pdo);

        $canonStmt = $this->pdo->prepare("SELECT id FROM permissions WHERE slug = ?");
        $canonStmt->execute(['thread.manage']);
        $canonPermId = (int)$canonStmt->fetchColumn();

        $rolePermStmt = $this->pdo->prepare("SELECT COUNT(*) FROM role_permissions WHERE role_id = 3 AND permission_id = ?");
        $rolePermStmt->execute([$canonPermId]);
        $this->assertSame(1, (int)$rolePermStmt->fetchColumn());

        $legacyCheck = $this->pdo->query("SELECT COUNT(*) FROM permissions WHERE slug = 'admin.topics'");
        $this->assertSame(1, (int)$legacyCheck->fetchColumn());
    }

    public function testPrincipalAuthorizationWithEnumsAndAliases(): void
    {
        $this->assertTrue($this->auth->allows(1, SystemCapability::ADMIN_ACCESS));
        $this->assertTrue($this->auth->allows(1, SystemCapability::THREAD_CREATE));
        $this->assertTrue($this->auth->allows(1, 'thread.create'));
        $this->assertTrue($this->auth->allows(1, 'admin.topics'));

        $this->assertTrue($this->auth->hasCapability(1, SystemCapability::ROOT));
        $this->assertTrue($this->auth->allows(1, 'nonexistent.permission.slug'));
    }

    public function testCompoundPermissionImplicationGrantsChildPermissions(): void
    {
        $now = date('Y-m-d H:i:s');

        $roleStmt = $this->pdo->prepare("INSERT INTO roles (name, slug, created_at, updated_at) VALUES (?, ?, ?, ?)");
        $roleStmt->execute(['Custom Thread Lead', 'thread_lead_' . uniqid(), $now, $now]);
        $roleId = (int)$this->pdo->lastInsertId();

        $permStmt = $this->pdo->prepare("SELECT id FROM permissions WHERE slug = ?");
        $permStmt->execute(['thread.manage']);
        $permId = (int)$permStmt->fetchColumn();

        $this->pdo->exec("INSERT INTO role_permissions (role_id, permission_id) VALUES ({$roleId}, {$permId})");

        $userStmt = $this->pdo->prepare("INSERT INTO users (username, email, password_hash, role_id, is_active, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $userStmt->execute(['lead_user_' . uniqid(), 'lead_' . uniqid() . '@example.com', 'hash', $roleId, 1, UserStatus::ACTIVE->value, $now, $now]);
        $userId = (int)$this->pdo->lastInsertId();

        $this->assertTrue($this->auth->allows($userId, SystemCapability::THREAD_MANAGE));

        $this->assertTrue($this->auth->allows($userId, SystemCapability::THREAD_EDIT_ANY));
        $this->assertTrue($this->auth->allows($userId, SystemCapability::THREAD_DELETE_ANY));
        $this->assertTrue($this->auth->allows($userId, 'thread.edit_any'));

        $this->assertFalse($this->auth->allows($userId, SystemCapability::MEMBER_DELETE));
    }

    public function testInactiveUserIsDeniedAccess(): void
    {
        $now = date('Y-m-d H:i:s');
        $userStmt = $this->pdo->prepare("INSERT INTO users (username, email, password_hash, role_id, is_active, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $userStmt->execute(['inactive_' . uniqid(), 'inactive_' . uniqid() . '@example.com', 'hash', 2, 0, UserStatus::BANNED->value, $now, $now]);
        $userId = (int)$this->pdo->lastInsertId();

        $this->assertFalse($this->auth->allows($userId, SystemCapability::THREAD_CREATE));
    }
}
