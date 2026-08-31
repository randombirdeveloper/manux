<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Infrastructure\Persistence\EntityFailedJobRepository;
use App\Infrastructure\Queue\FileQueueWorkerHeartbeat;
use App\Queue\drivers\FileQueueDriver;
use App\Queue\PhpJobSerializer;
use App\Queue\Worker;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\QueueProbeJob;

final class QueueRuntimeContractTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'queue-runtime-' . bin2hex(random_bytes(8));
        mkdir($this->directory, 0755, true);
        QueueProbeJob::$handled = 0;
    }

    protected function tearDown(): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($this->directory);
    }

    public function testFileQueueKeepsDelayedJobsUnavailable(): void
    {
        $serializer = new PhpJobSerializer([QueueProbeJob::class]);
        $queue = new FileQueueDriver($this->directory, $serializer);
        $job = new QueueProbeJob();
        $job->releaseAfter(60);

        self::assertTrue($queue->push($job));
        self::assertNull($queue->pop());
        self::assertSame(1, $queue->size());
        self::assertTrue($queue->isHealthy());
    }

    public function testWorkerStopsAtResourceLimitAndRecordsHeartbeat(): void
    {
        $serializer = new PhpJobSerializer([QueueProbeJob::class]);
        $queue = new FileQueueDriver($this->directory, $serializer);
        $connection = new Connection(['driver' => 'memory']);
        (new MigrationRunner($connection))->runUp();
        $heartbeat = new FileQueueWorkerHeartbeat($this->directory . '/heartbeat.json');
        $worker = new Worker(
            $queue,
            new EntityFailedJobRepository(new EntityManager($connection)),
            $serializer,
            null,
            $heartbeat
        );

        $worker->work(maxMemoryMegabytes: 1, sleep: 0);

        $latest = $heartbeat->latest();
        self::assertIsArray($latest);
        self::assertSame('stopped', $latest['status']);
        self::assertSame(0, $latest['processed_jobs']);
        self::assertGreaterThan(0, $latest['memory_bytes']);
    }
}
