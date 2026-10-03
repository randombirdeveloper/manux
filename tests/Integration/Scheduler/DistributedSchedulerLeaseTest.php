<?php

declare(strict_types=1);

namespace Tests\Integration\Scheduler;

use App\Database\Connection;
use App\Database\MigrationRunner;
use App\Scheduler\ScheduledTaskRunner;
use App\Scheduler\SchedulerLeaseManager;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class DistributedSchedulerLeaseTest extends TestCase
{
    private Connection $connection;
    private SchedulerLeaseManager $leaseManager;
    private ScheduledTaskRunner $taskRunner;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->leaseManager = new SchedulerLeaseManager($this->connection);
        $this->taskRunner = new ScheduledTaskRunner($this->connection);
    }

    public function testAcquireAndRenewLease(): void
    {
        $owner1 = 'node_primary_1';
        $owner2 = 'node_secondary_2';

        $acquired1 = $this->leaseManager->acquireLease('scheduler_master', $owner1, 60);
        $this->assertTrue($acquired1);

        $acquired2 = $this->leaseManager->acquireLease('scheduler_master', $owner2, 60);
        $this->assertFalse($acquired2);

        $renewed1 = $this->leaseManager->renewLease('scheduler_master', $owner1, 120);
        $this->assertTrue($renewed1);

        $renewed2 = $this->leaseManager->renewLease('scheduler_master', $owner2, 120);
        $this->assertFalse($renewed2);

        $releasedWrong = $this->leaseManager->releaseLease('scheduler_master', $owner2);
        $this->assertFalse($releasedWrong);

        $releasedCorrect = $this->leaseManager->releaseLease('scheduler_master', $owner1);
        $this->assertTrue($releasedCorrect);

        $acquiredAfterRelease = $this->leaseManager->acquireLease('scheduler_master', $owner2, 60);
        $this->assertTrue($acquiredAfterRelease);
    }

    public function testTaskExecutionDeduplicationInSameSlot(): void
    {
        $executionCount = 0;
        $slot = '2026-10-01 10:00';
        $taskKey = 'cron.backup_and_sitemap';
        $tenantId = 'tenant_prod';

        $res1 = $this->taskRunner->executeTask($taskKey, $tenantId, $slot, function () use (&$executionCount): string {
            $executionCount++;
            return 'success_payload';
        });

        $this->assertSame(1, $executionCount);
        $this->assertSame('success', $res1['status']);
        $this->assertSame('success_payload', $res1['result']);

        $res2 = $this->taskRunner->executeTask($taskKey, $tenantId, $slot, function () use (&$executionCount): string {
            $executionCount++;
            return 'should_not_run';
        });

        $this->assertSame('skipped', $res2['status']);
        $this->assertSame(1, $executionCount);

        $nextSlot = '2026-10-01 10:01';
        $res3 = $this->taskRunner->executeTask($taskKey, $tenantId, $nextSlot, function () use (&$executionCount): string {
            $executionCount++;
            return 'second_run_success';
        });

        $this->assertSame('success', $res3['status']);
        $this->assertSame(2, $executionCount);
    }

    public function testTaskExecutionFailureAuditLogged(): void
    {
        $slot = '2026-10-01 10:15';
        $taskKey = 'cron.failing_job';
        $tenantId = 'default';

        $res = $this->taskRunner->executeTask($taskKey, $tenantId, $slot, function (): string {
            throw new RuntimeException('Intentional job explosion');
        });

        $this->assertSame('failed', $res['status']);
        $this->assertStringContainsString('Intentional job explosion', (string)$res['error']);
    }
}
