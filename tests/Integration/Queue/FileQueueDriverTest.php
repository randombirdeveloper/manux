<?php

declare(strict_types=1);

namespace Tests\Integration\Queue;

use App\Queue\Job;
use App\Queue\PhpJobSerializer;
use App\Queue\drivers\FileQueueDriver;
use PHPUnit\Framework\TestCase;

final class FileQueueTestSampleJob extends Job
{
    public bool $executed = false;

    public function handle(): void
    {
        $this->executed = true;
    }
}

final class FileQueueDriverTest extends TestCase
{
    private string $tempStorage;
    private FileQueueDriver $driver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempStorage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'file_queue_test_' . bin2hex(random_bytes(6));
        @mkdir($this->tempStorage, 0755, true);
        $serializer = new PhpJobSerializer([FileQueueTestSampleJob::class]);
        $this->driver = new FileQueueDriver($this->tempStorage, $serializer);
    }

    protected function tearDown(): void
    {
        $this->recursiveDelete($this->tempStorage);
        parent::tearDown();
    }

    public function testIsHealthyReturnsTrueForWritableDirectory(): void
    {
        self::assertTrue($this->driver->isHealthy());
    }

    public function testPushPopAndAckCycle(): void
    {
        $job = new FileQueueTestSampleJob();
        $pushed = $this->driver->push($job, 'default');
        self::assertTrue($pushed);
        self::assertSame(1, $this->driver->size('default'));

        $popped = $this->driver->pop('default');
        self::assertInstanceOf(FileQueueTestSampleJob::class, $popped);

        $acked = $this->driver->ack($popped, 'default');
        self::assertTrue($acked);
        self::assertSame(0, $this->driver->size('default'));
    }

    public function testNackRequeuesJob(): void
    {
        $job = new FileQueueTestSampleJob();
        $this->driver->push($job, 'default');
        $popped = $this->driver->pop('default');
        self::assertNotNull($popped);

        $nacked = $this->driver->nack($popped, 'default', 0);
        self::assertTrue($nacked);
        self::assertSame(1, $this->driver->size('default'));

        $rePopped = $this->driver->pop('default');
        self::assertNotNull($rePopped);
        $this->driver->ack($rePopped, 'default');
    }

    public function testDelayedJobIsNotPoppedBeforeAvailableTime(): void
    {
        $job = new FileQueueTestSampleJob();
        $job->availableAt = time() + 300;
        $this->driver->push($job, 'default');

        $popped = $this->driver->pop('default');
        self::assertNull($popped);
        self::assertSame(1, $this->driver->size('default'));
    }

    public function testReclaimExpiredReservedJobs(): void
    {
        $job = new FileQueueTestSampleJob();
        $this->driver->push($job, 'default');
        $popped = $this->driver->pop('default');
        self::assertNotNull($popped);

        $reclaimed0 = $this->driver->reclaimExpired('default', 3600);
        self::assertSame(0, $reclaimed0);

        $reclaimedImmediate = $this->driver->reclaimExpired('default', 0);
        self::assertSame(1, $reclaimedImmediate);

        $rePopped = $this->driver->pop('default');
        self::assertNotNull($rePopped);
        $this->driver->ack($rePopped, 'default');
    }

    public function testClearEmptiesQueue(): void
    {
        $this->driver->push(new FileQueueTestSampleJob(), 'default');
        $this->driver->push(new FileQueueTestSampleJob(), 'default');
        self::assertSame(2, $this->driver->size('default'));

        $cleared = $this->driver->clear('default');
        self::assertTrue($cleared);
        self::assertSame(0, $this->driver->size('default'));
    }

    private function recursiveDelete(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $files = glob($dir . '/*') ?: [];
        foreach ($files as $file) {
            if (is_dir($file)) {
                $this->recursiveDelete($file);
            } else {
                @unlink($file);
            }
        }
        @rmdir($dir);
    }
}
