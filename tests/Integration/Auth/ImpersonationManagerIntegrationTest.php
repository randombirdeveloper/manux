<?php

declare(strict_types=1);

namespace Tests\Integration\Auth;

use App\Auth\ImpersonationManager;
use App\Database\Connection;
use PDO;
use PHPUnit\Framework\TestCase;

class ImpersonationManagerIntegrationTest extends TestCase
{
    private ImpersonationManager $manager;
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('CREATE TABLE audit_logs (id INTEGER PRIMARY KEY, user_id INTEGER, action TEXT, entity_type TEXT, entity_id TEXT, changes_json TEXT, ip_address TEXT, created_at TEXT)');

        $connection = new Connection($this->pdo);
        $this->manager = new ImpersonationManager($connection);
        $_SESSION = [];
    }

    public function testStartAndStopImpersonation(): void
    {
        $adminId = 1;
        $targetUserId = 42;

        $started = $this->manager->startImpersonation($adminId, $targetUserId, '192.168.1.50');
        $this->assertTrue($started);
        $this->assertTrue($this->manager->isImpersonating());
        $this->assertSame($adminId, $this->manager->getOriginalAdminId());
        $this->assertSame($targetUserId, $this->manager->getImpersonatedUserId());
        $this->assertSame($targetUserId, $_SESSION['user_id']);

        $stmt = $this->pdo->query("SELECT * FROM audit_logs WHERE action = 'user.impersonate'");
        $log = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($log);
        $this->assertSame('1', (string)$log['user_id']);
        $this->assertSame('42', (string)$log['entity_id']);

        $restoredAdminId = $this->manager->stopImpersonation('192.168.1.50');
        $this->assertSame($adminId, $restoredAdminId);
        $this->assertFalse($this->manager->isImpersonating());
        $this->assertNull($this->manager->getOriginalAdminId());
        $this->assertNull($this->manager->getImpersonatedUserId());
        $this->assertSame($adminId, $_SESSION['user_id']);

        $stmtStop = $this->pdo->query("SELECT * FROM audit_logs WHERE action = 'user.impersonate_stop'");
        $stopLog = $stmtStop->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($stopLog);
    }

    public function testCannotImpersonateSelfOrInvalidId(): void
    {
        $this->assertFalse($this->manager->startImpersonation(1, 1));
        $this->assertFalse($this->manager->startImpersonation(2, 1));
        $this->assertFalse($this->manager->startImpersonation(0, 5));
        $this->assertFalse($this->manager->startImpersonation(5, 0));
        $this->assertFalse($this->manager->isImpersonating());
    }
}
