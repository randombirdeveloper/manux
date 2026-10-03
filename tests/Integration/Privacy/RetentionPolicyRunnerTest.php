<?php

declare(strict_types=1);

namespace Tests\Integration\Privacy;

use App\Privacy\RetentionPolicyRunner;
use App\Tenancy\TenantContext;
use PDO;
use PHPUnit\Framework\TestCase;

final class RetentionPolicyRunnerTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        TenantContext::reset();
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->pdo->exec('CREATE TABLE audit_logs (id INTEGER PRIMARY KEY, action TEXT, created_at TEXT, tenant_id TEXT)');
        $this->pdo->exec('CREATE TABLE telemetry_metrics (id INTEGER PRIMARY KEY, metric_name TEXT, created_at TEXT, tenant_id TEXT)');
        $this->pdo->exec('CREATE TABLE sessions (id INTEGER PRIMARY KEY, session_id TEXT, last_activity TEXT, tenant_id TEXT)');
        $this->pdo->exec('CREATE TABLE notifications (id INTEGER PRIMARY KEY, is_read INTEGER, created_at TEXT, tenant_id TEXT)');

        $oldDate = '2020-01-01 00:00:00';
        $recentDate = gmdate('Y-m-d H:i:s');

        $this->pdo->exec("INSERT INTO audit_logs VALUES (1, 'old.action', '{$oldDate}', 'tenant_1')");
        $this->pdo->exec("INSERT INTO audit_logs VALUES (2, 'new.action', '{$recentDate}', 'tenant_1')");

        $this->pdo->exec("INSERT INTO telemetry_metrics VALUES (1, 'req.lat', '{$oldDate}', 'tenant_1')");
        $this->pdo->exec("INSERT INTO telemetry_metrics VALUES (2, 'req.lat', '{$recentDate}', 'tenant_1')");

        $this->pdo->exec("INSERT INTO sessions VALUES (1, 'sess_old', '{$oldDate}', 'tenant_1')");
        $this->pdo->exec("INSERT INTO sessions VALUES (2, 'sess_new', '{$recentDate}', 'tenant_1')");

        $this->pdo->exec("INSERT INTO notifications VALUES (1, 1, '{$oldDate}', 'tenant_1')");
        $this->pdo->exec("INSERT INTO notifications VALUES (2, 0, '{$oldDate}', 'tenant_1')");
        $this->pdo->exec("INSERT INTO notifications VALUES (3, 1, '{$recentDate}', 'tenant_1')");
    }

    protected function tearDown(): void
    {
        TenantContext::reset();
    }

    public function testRetentionPolicyRunnerPurgesOldRecords(): void
    {
        TenantContext::setTenantId('tenant_1');
        $runner = new RetentionPolicyRunner($this->pdo);

        $summary = $runner->runAll([
            'audit_logs' => 365,
            'telemetry' => 30,
            'sessions' => 30,
            'notifications' => 90,
        ]);

        self::assertSame(1, $summary['audit_logs_purged']);
        self::assertSame(1, $summary['telemetry_purged']);
        self::assertSame(1, $summary['sessions_purged']);
        self::assertSame(1, $summary['notifications_purged']);

        $auditCount = (int)$this->pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
        self::assertSame(1, $auditCount);

        $telemetryCount = (int)$this->pdo->query('SELECT COUNT(*) FROM telemetry_metrics')->fetchColumn();
        self::assertSame(1, $telemetryCount);

        $sessionsCount = (int)$this->pdo->query('SELECT COUNT(*) FROM sessions')->fetchColumn();
        self::assertSame(1, $sessionsCount);

        $notifCount = (int)$this->pdo->query('SELECT COUNT(*) FROM notifications')->fetchColumn();
        self::assertSame(2, $notifCount);
    }
}
