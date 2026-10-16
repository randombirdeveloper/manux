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
use App\Queue\PhpJobSerializer;
use App\Database\EntityManager;
use App\Infrastructure\Persistence\EntityFailedJobRepository;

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
    public int $backoffSeconds = 0;

    public function handle(): void
    {
        throw new \RuntimeException('Simulated job failure');
    }
}

class QueueWorkerTest extends TestCase
{
    private array $queueDirs = [];

    public function setUp(): void
    {
        SampleSuccessJob::$executed = false;
        $this->queueDirs = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->queueDirs as $dir) {
            $this->removeDirectory($dir);
        }
        $this->queueDirs = [];
        parent::tearDown();
    }

    private function createQueueDir(): string
    {
        $dir = __DIR__ . '/../../storage/test_queue_' . uniqid('', true);
        $this->queueDirs[] = $dir;
        return $dir;
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir);
        if (!is_array($items)) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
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
        $queueDir = $this->createQueueDir();
        $serializer = new PhpJobSerializer([SampleSuccessJob::class, SampleFailingJob::class]);
        $driver = new FileQueueDriver($queueDir, $serializer);
        $driver->clear('default');

        $job = new SampleSuccessJob();
        $driver->push($job, 'default');

        self::assertSame(1, $driver->size('default'));

        $connection = new Connection(['driver' => 'memory']);
        $runner = new MigrationRunner($connection);
        $runner->runUp();

        $worker = new Worker($driver, new EntityFailedJobRepository(new EntityManager($connection)), $serializer);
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

    public function testMaxBackoffSecondsIsEnforced(): void
    {
        $queueDir = $this->createQueueDir();
        $serializer = new PhpJobSerializer([SampleFailingJob::class]);
        $driver = new FileQueueDriver($queueDir, $serializer);
        $connection = new Connection(['driver' => 'memory']);

        $worker = new Worker($driver, new EntityFailedJobRepository(new EntityManager($connection)), $serializer);
        $worker->setMaxBackoffSeconds(15);
        self::assertSame(15, $worker->getMaxBackoffSeconds());

        $worker->setDefaultTimeout(30);
        self::assertSame(30, $worker->getDefaultTimeout());
    }

    public function testPriorityQueuesArraySupport(): void
    {
        $queueDir = $this->createQueueDir();
        $serializer = new PhpJobSerializer([SampleSuccessJob::class]);
        $driver = new FileQueueDriver($queueDir, $serializer);
        $connection = new Connection(['driver' => 'memory']);

        $lowJob = new SampleSuccessJob();
        $highJob = new SampleSuccessJob();

        $driver->push($lowJob, 'low');
        $driver->push($highJob, 'high');

        $worker = new Worker($driver, new EntityFailedJobRepository(new EntityManager($connection)), $serializer);

        self::assertSame(1, $driver->size('high'));
        self::assertSame(1, $driver->size('low'));

        $worker->processNextJob(['high', 'low']);

        self::assertSame(0, $driver->size('high'));
        self::assertSame(1, $driver->size('low'));
    }

    public function testDeadLetterQueueReceivesExhaustedJob(): void
    {
        $queueDir = $this->createQueueDir();
        $serializer = new PhpJobSerializer([SampleFailingJob::class]);
        $driver = new FileQueueDriver($queueDir, $serializer);
        $connection = new Connection(['driver' => 'memory']);
        $runner = new MigrationRunner($connection);
        $runner->runUp();

        $worker = new Worker($driver, new EntityFailedJobRepository(new EntityManager($connection)), $serializer);
        $worker->setDeadLetterQueue(true, 'dlq_test');

        self::assertTrue($worker->isDeadLetterQueueEnabled());
        self::assertSame('dlq_test', $worker->getDeadLetterQueue());

        $failingJob = new SampleFailingJob();
        $driver->push($failingJob, 'default');

        $worker->processNextJob('default');
        $worker->processNextJob('default');

        self::assertSame(1, $driver->size('dlq_test'));
    }
}
