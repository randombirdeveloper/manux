<?php

declare(strict_types=1);

namespace Tests\Integration;


use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\MigrationRunner;
use App\Queue\drivers\FileQueueDriver;
use App\Queue\drivers\SyncQueueDriver;
use App\Queue\Job;
use App\Queue\Worker;

class SampleSuccessJob extends Job
{
    public static bool $executed = false;

    public function handle(): void
    {
        self::$executed = true;
    }
}

class SampleFailingJob extends Job
{
    public int $maxTries = 2;

    public function handle(): void
    {
        throw new \RuntimeException('Simulated job failure');
    }
}

class QueueWorkerTest extends TestCase
{
    public function setUp(): void
    {
        SampleSuccessJob::$executed = false;
    }

    public function testSyncQueueDriverInstantExecution(): void
    {
        $driver = new SyncQueueDriver();
        $job = new SampleSuccessJob();

        $driver->push($job);

        self::assertTrue(SampleSuccessJob::$executed);
    }

    public function testFileQueueDriverAndWorkerWithRetryAndDLQ(): void
    {
        $queueDir = __DIR__ . '/../../storage/test_queue_' . uniqid('', true);
        $driver = new FileQueueDriver($queueDir);
        $driver->clear('default');

        $job = new SampleSuccessJob();
        $driver->push($job, 'default');

        self::assertSame(1, $driver->size('default'));

        $connection = new Connection(['driver' => 'memory']);
        $runner = new MigrationRunner($connection);
        $runner->runUp();

        $worker = new Worker($driver, $connection);
        $processed = $worker->processNextJob('default');

        self::assertTrue($processed);
        self::assertTrue(SampleSuccessJob::$executed);

        
        $failingJob = new SampleFailingJob();
        $driver->push($failingJob, 'default');

        
        $worker->processNextJob('default');
        
        $worker->processNextJob('default');

        $pdo = $connection->getPdo();
        $stmt = $pdo->query("SELECT COUNT(*) FROM failed_jobs");
        $failedCount = (int)$stmt->fetchColumn();

        self::assertGreaterThanOrEqual(1, $failedCount);
    }
}
