<?php

declare(strict_types=1);

namespace Tests\Integration\Privacy;

use App\Privacy\DataDeletionService;
use App\Tenancy\TenantContext;
use PDO;
use PHPUnit\Framework\TestCase;

final class DataDeletionServiceTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        TenantContext::reset();
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->pdo->exec('CREATE TABLE users (id INTEGER, username TEXT, email TEXT, password_hash TEXT, status TEXT, remember_token TEXT, two_factor_secret TEXT, two_factor_recovery_codes TEXT, bio TEXT, avatar TEXT, ip_address TEXT, tenant_id TEXT, PRIMARY KEY (id, tenant_id))');
        $this->pdo->exec('CREATE TABLE sessions (id INTEGER, user_id INTEGER, session_id TEXT, last_activity TEXT, tenant_id TEXT, PRIMARY KEY (id, tenant_id))');
        $this->pdo->exec('CREATE TABLE notifications (id INTEGER, user_id INTEGER, message TEXT, is_read INTEGER, created_at TEXT, tenant_id TEXT, PRIMARY KEY (id, tenant_id))');
        $this->pdo->exec('CREATE TABLE bookmarks (id INTEGER, user_id INTEGER, thread_id INTEGER, tenant_id TEXT, PRIMARY KEY (id, tenant_id))');

        $this->pdo->exec("INSERT INTO users VALUES (5, 'target_user', 'target@example.com', 'original_hash', 'active', 'token', '2fa_secret', 'codes', 'Bio here', 'avatar.jpg', '10.0.0.99', 'tenant_x')");
        $this->pdo->exec("INSERT INTO sessions VALUES (1, 5, 'sess_1', '2026-09-20 12:00:00', 'tenant_x')");
        $this->pdo->exec("INSERT INTO notifications VALUES (1, 5, 'Hello', 1, '2026-09-20 12:00:00', 'tenant_x')");
        $this->pdo->exec("INSERT INTO bookmarks VALUES (1, 5, 100, 'tenant_x')");

        $this->pdo->exec("INSERT INTO users VALUES (5, 'other_tenant_user', 'other@example.com', 'hash', 'active', 'token', null, null, null, null, '1.1.1.1', 'tenant_y')");
    }

    protected function tearDown(): void
    {
        TenantContext::reset();
    }

    public function testAnonymizeUserScramblesDataInTenantScope(): void
    {
        TenantContext::setTenantId('tenant_x');
        $service = new DataDeletionService($this->pdo);

        $result = $service->anonymizeUser(5);

        self::assertTrue($result['found']);
        self::assertTrue($result['anonymized']);
        self::assertSame('deleted_user_5', $result['new_username']);
        self::assertSame(1, $result['sessions_purged']);

        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = 5 AND tenant_id = :tenant');
        $stmt->execute([':tenant' => 'tenant_x']);
        $userX = $stmt->fetch(PDO::FETCH_ASSOC);

        self::assertSame('deleted_user_5', $userX['username']);
        self::assertSame('deleted_5@privacy.local', $userX['email']);
        self::assertSame('deleted', $userX['status']);
        self::assertNull($userX['remember_token']);
        self::assertNull($userX['two_factor_secret']);
        self::assertSame('10.0.0.0', $userX['ip_address']);

        $stmtY = $this->pdo->prepare('SELECT * FROM users WHERE id = 5 AND tenant_id = :tenant');
        $stmtY->execute([':tenant' => 'tenant_y']);
        $userY = $stmtY->fetch(PDO::FETCH_ASSOC);

        self::assertSame('other_tenant_user', $userY['username']);
        self::assertSame('active', $userY['status']);
    }

    public function testHardDeleteUserRemovesRecords(): void
    {
        TenantContext::setTenantId('tenant_x');
        $service = new DataDeletionService($this->pdo);

        $result = $service->hardDeleteUser(5);
        self::assertTrue($result['deleted']);

        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM users WHERE id = 5 AND tenant_id = :tenant');
        $stmt->execute([':tenant' => 'tenant_x']);
        self::assertSame(0, (int)$stmt->fetchColumn());

        $stmtY = $this->pdo->prepare('SELECT COUNT(*) FROM users WHERE id = 5 AND tenant_id = :tenant');
        $stmtY->execute([':tenant' => 'tenant_y']);
        self::assertSame(1, (int)$stmtY->fetchColumn());
    }
}
