<?php

declare(strict_types=1);

namespace Tests\Unit;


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

        if (!SampleSuccessJob::$executed) {
            throw new \Exception('SyncQueueDriver failed to execute job instantly');
        }
    }

    public function testFileQueueDriverAndWorkerWithRetryAndDLQ(): void
    {
        $queueDir = __DIR__ . '/../../storage/test_queue_' . uniqid('', true);
        $driver = new FileQueueDriver($queueDir);
        $driver->clear('default');

        $job = new SampleSuccessJob();
        $driver->push($job, 'default');

        if ($driver->size('default') !== 1) {
            throw new \Exception('FileQueueDriver failed to store job');
        }

        $connection = new Connection(['driver' => 'memory']);
        $runner = new MigrationRunner($connection);
        $runner->runUp();

        $worker = new Worker($driver, $connection);
        $processed = $worker->processNextJob('default');

        if (!$processed || !SampleSuccessJob::$executed) {
            throw new \Exception('Worker failed to process job from FileQueueDriver');
        }

        // Test Failing Job -> DLQ (failed_jobs)
        $failingJob = new SampleFailingJob();
        $driver->push($failingJob, 'default');

        // Attempt 1 -> Fails, re-queued
        $worker->processNextJob('default');
        // Attempt 2 -> Fails max tries, logged to failed_jobs DLQ
        $worker->processNextJob('default');

        $pdo = $connection->getPdo();
        $stmt = $pdo->query("SELECT COUNT(*) FROM failed_jobs");
        $failedCount = (int)$stmt->fetchColumn();

        if ($failedCount < 1) {
            throw new \Exception('Worker failed to log dead letter job into failed_jobs table');
        }
    }
}
