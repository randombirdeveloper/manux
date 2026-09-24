<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\LiveMigration\ChangeRecord;
use App\Database\LiveMigration\ChangeStreamTracker;
use App\Database\LiveMigration\DataIntegrityVerifier;
use App\Database\LiveMigration\DataSyncCoordinator;
use App\Database\LiveMigration\MigrationMode;
use App\Database\LiveMigration\SnapshotReplicator;
use App\Database\LiveMigration\ZeroDowntimeMigrationGateway;
use PDO;
use PHPUnit\Framework\TestCase;

final class ZeroDowntimeLiveMigrationTest extends TestCase
{
    private PDO $sourcePdo;
    private PDO $targetPdo;
    private Connection $sourceConn;
    private Connection $targetConn;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sourcePdo = new PDO('sqlite::memory:');
        $this->targetPdo = new PDO('sqlite::memory:');
        $this->sourceConn = new Connection($this->sourcePdo);
        $this->targetConn = new Connection($this->targetPdo);

        $this->sourcePdo->exec("
            CREATE TABLE test_users (
                id INTEGER PRIMARY KEY,
                username TEXT NOT NULL,
                email TEXT NOT NULL,
                created_at TEXT NOT NULL
            );
            CREATE TABLE test_posts (
                id INTEGER PRIMARY KEY,
                user_id INTEGER NOT NULL,
                content TEXT NOT NULL
            );
        ");

        $this->targetPdo->exec("
            CREATE TABLE test_users (
                id INTEGER PRIMARY KEY,
                username TEXT NOT NULL,
                email TEXT NOT NULL,
                created_at TEXT NOT NULL
            );
            CREATE TABLE test_posts (
                id INTEGER PRIMARY KEY,
                user_id INTEGER NOT NULL,
                content TEXT NOT NULL
            );
        ");
    }

    public function testChangeStreamTracker(): void
    {
        $tracker = new ChangeStreamTracker();
        self::assertSame(0, $tracker->count());

        $r1 = $tracker->record('test_users', 'insert', ['id' => 1], ['username' => 'alice', 'email' => 'alice@test.local']);
        $r2 = $tracker->record('test_users', 'update', ['id' => 1], ['username' => 'alice_updated']);

        self::assertSame(2, $tracker->count());
        self::assertSame(2, $tracker->pendingCount());

        $pending = $tracker->getPendingChanges();
        self::assertCount(2, $pending);

        $tracker->markReplayed($r1->sequence);
        self::assertSame(1, $tracker->pendingCount());

        $tracker->clear();
        self::assertSame(0, $tracker->count());
    }

    public function testSnapshotReplicatorAndIntegrityVerifier(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            $this->sourcePdo->exec("INSERT INTO test_users (id, username, email, created_at) VALUES ({$i}, 'user_{$i}', 'user_{$i}@test.local', '2026-09-24 10:00:00')");
        }
        for ($j = 1; $j <= 15; $j++) {
            $this->sourcePdo->exec("INSERT INTO test_posts (id, user_id, content) VALUES ({$j}, " . (($j % 25) + 1) . ", 'Post content {$j}')");
        }

        $replicator = new SnapshotReplicator(10);
        $stats = $replicator->replicateTables($this->sourcePdo, $this->targetPdo, ['test_users', 'test_posts']);

        self::assertSame(2, $stats['tables_replicated']);
        self::assertSame(40, $stats['rows_copied']);

        $verifier = new DataIntegrityVerifier();
        $report = $verifier->verifyParity($this->sourcePdo, $this->targetPdo, ['test_users', 'test_posts']);

        self::assertTrue($report['is_consistent']);
        self::assertSame(2, $report['matched_count']);
        self::assertSame(0, $report['mismatched_count']);

        $this->targetPdo->exec("UPDATE test_users SET username = 'tampered' WHERE id = 1");
        $tamperedReport = $verifier->verifyParity($this->sourcePdo, $this->targetPdo, ['test_users', 'test_posts']);
        self::assertFalse($tamperedReport['is_consistent']);
        self::assertSame(1, $tamperedReport['mismatched_count']);
    }

    public function testZeroDowntimeGatewayDualWriteAndCutover(): void
    {
        $gateway = new ZeroDowntimeMigrationGateway(
            $this->sourceConn,
            $this->targetConn,
            null,
            MigrationMode::DUAL_WRITE
        );

        $gateway->executeMutation(
            'test_users',
            'insert',
            ['id' => 101],
            ['id' => 101, 'username' => 'live_user', 'email' => 'live@test.local', 'created_at' => '2026-09-24 12:00:00'],
            function (PDO $pdo): bool {
                return (bool)$pdo->exec("INSERT INTO test_users (id, username, email, created_at) VALUES (101, 'live_user', 'live@test.local', '2026-09-24 12:00:00')");
            }
        );

        $sourceCount = (int)$this->sourcePdo->query("SELECT COUNT(*) FROM test_users WHERE id = 101")->fetchColumn();
        $targetCount = (int)$this->targetPdo->query("SELECT COUNT(*) FROM test_users WHERE id = 101")->fetchColumn();

        self::assertSame(1, $sourceCount);
        self::assertSame(1, $targetCount);

        $metrics = $gateway->getMetrics();
        self::assertSame(1, $metrics['primary_writes']);
        self::assertSame(1, $metrics['shadow_writes_success']);

        $gateway->cutover();
        self::assertSame(MigrationMode::CUTOVER, $gateway->getMode());
        self::assertSame($this->targetConn, $gateway->getPrimaryConnection());
    }

    public function testDataSyncCoordinatorFullLifecycle(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->sourcePdo->exec("INSERT INTO test_users (id, username, email, created_at) VALUES ({$i}, 'orig_{$i}', 'orig_{$i}@test.local', '2026-09-24 10:00:00')");
        }

        $gateway = new ZeroDowntimeMigrationGateway(
            $this->sourceConn,
            $this->targetConn,
            null,
            MigrationMode::IDLE
        );

        $coordinator = new DataSyncCoordinator();
        $result = $coordinator->runFullMigration($gateway, ['test_users'], true);

        self::assertTrue($result['success']);
        self::assertTrue($result['cutover_executed']);
        self::assertSame(MigrationMode::CUTOVER->value, $result['mode']);
        self::assertSame(10, $result['snapshot_stats']['rows_copied']);
    }
}
