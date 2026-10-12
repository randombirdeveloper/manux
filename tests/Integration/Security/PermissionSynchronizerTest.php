<?php

declare(strict_types=1);

namespace Tests\Integration\Security;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\Role;
use App\Security\PermissionRegistry;
use App\Security\PermissionSynchronizer;
use PDO;
use PHPUnit\Framework\TestCase;

final class PermissionSynchronizerTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private PermissionSynchronizer $synchronizer;

    protected function setUp(): void
    {
        parent::setUp();

        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->exec('
            CREATE TABLE roles (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                code VARCHAR(50) NOT NULL,
                name VARCHAR(100) NOT NULL,
                slug VARCHAR(50) NULL,
                level INTEGER NOT NULL DEFAULT 0
            );
            CREATE TABLE permissions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                slug VARCHAR(100) NOT NULL UNIQUE,
                name VARCHAR(150) NOT NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL
            );
            CREATE TABLE role_permissions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                role_id INTEGER NOT NULL,
                permission_id INTEGER NOT NULL,
                created_at DATETIME NULL,
                UNIQUE (role_id, permission_id)
            );
        ');

        $pdo->exec("
            INSERT INTO roles (id, code, name, slug, level) VALUES
            (1, 'super_admin', 'Super Admin', 'super_admin', 100),
            (2, 'administrator', 'Administrator', 'admin', 90),
            (3, 'moderator', 'Moderator', 'moderator', 50),
            (4, 'vip', 'VIP', 'vip', 20),
            (5, 'member', 'Member', 'member', 10),
            (6, 'banned', 'Banned', 'banned', 0),
            (7, 'guest', 'Guest', 'guest', 0);
        ");

        $this->connection = new Connection($pdo);
        $this->em = new EntityManager($this->connection);
        $this->synchronizer = new PermissionSynchronizer();
    }

    public function testInitialSyncAndIdempotentSecondSync(): void
    {
        $report1 = $this->synchronizer->sync($this->connection);

        self::assertNotEmpty($report1->createdPermissions);
        self::assertContains('system.root', $report1->createdPermissions);
        self::assertContains('thread.create', $report1->createdPermissions);
        self::assertGreaterThan(0, $report1->assignedRolePermissions);

        $pdo = $this->connection->getPdo();
        $stmt = $pdo->query('SELECT COUNT(*) FROM permissions');
        $count = (int)$stmt->fetchColumn();
        self::assertGreaterThan(30, $count);

        $report2 = $this->synchronizer->sync($this->connection);

        self::assertEmpty($report2->createdPermissions);
        self::assertEmpty($report2->updatedPermissions);
        self::assertSame(0, $report2->assignedRolePermissions);

        $stmt2 = $pdo->query('SELECT COUNT(*) FROM permissions');
        self::assertSame($count, (int)$stmt2->fetchColumn());
    }

    public function testUnknownPermissionsArePreserved(): void
    {
        $pdo = $this->connection->getPdo();
        $pdo->exec("INSERT INTO permissions (slug, name) VALUES ('custom.unknown_plugin_perm', 'Custom Unknown')");

        $report = $this->synchronizer->sync($this->connection);

        self::assertContains('custom.unknown_plugin_perm', $report->unknownPermissions);

        $stmt = $pdo->query("SELECT COUNT(*) FROM permissions WHERE slug = 'custom.unknown_plugin_perm'");
        self::assertSame(1, (int)$stmt->fetchColumn());
    }

    public function testGuestRoleCanCreateThreadsAndPosts(): void
    {
        $this->synchronizer->sync($this->connection);
        $pdo = $this->connection->getPdo();

        $statement = $pdo->query(
            "SELECT COUNT(*)
             FROM role_permissions rp
             INNER JOIN roles r ON r.id = rp.role_id
             INNER JOIN permissions p ON p.id = rp.permission_id
             WHERE (r.code = 'guest' OR r.slug = 'guest')
             AND p.slug IN ('thread.create', 'post.create')"
        );

        self::assertSame(2, (int)$statement->fetchColumn());
    }

    public function testLegacyAliasRoleAssignmentsAreCopiedToCanonical(): void
    {
        $pdo = $this->connection->getPdo();

        $pdo->exec("INSERT INTO permissions (slug, name) VALUES ('admin.topics', 'Legacy Admin Topics')");
        $legacyId = (int)$pdo->lastInsertId();

        $pdo->exec("INSERT INTO role_permissions (role_id, permission_id) VALUES (3, {$legacyId})");

        $report = $this->synchronizer->sync($this->connection);

        $stmt = $pdo->query("SELECT id FROM permissions WHERE slug = 'thread.manage'");
        $canonicalId = (int)$stmt->fetchColumn();
        self::assertGreaterThan(0, $canonicalId);

        $stmtRole = $pdo->query("SELECT COUNT(*) FROM role_permissions WHERE role_id = 3 AND permission_id = {$canonicalId}");
        self::assertSame(1, (int)$stmtRole->fetchColumn());

        $stmtLegacy = $pdo->query("SELECT COUNT(*) FROM role_permissions WHERE role_id = 3 AND permission_id = {$legacyId}");
        self::assertSame(1, (int)$stmtLegacy->fetchColumn());
    }
}
