<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Operations\Domain\Repository\FailedJobRepositoryInterface;
use App\Domain\Entities\FailedJob;
use App\Logging\Logger;
use App\Queue\AckableQueueInterface;
use App\Queue\Job;
use App\Queue\JobSerializerInterface;
use App\Queue\PhpJobSerializer;
use App\Queue\QueueInterface;
use App\Queue\Worker;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class TestSuccessfulJob extends Job
{
    public static bool $executed = false;

    public function handle(): void
    {
        self::$executed = true;
    }
}

class TestFailingJob extends Job
{
    public int $maxTries = 2;

    public function handle(): void
    {
        throw new RuntimeException('Job execution failed intentionally');
    }
}

class InMemoryAckableQueueDriver implements QueueInterface, AckableQueueInterface
{
    public array $pushed = [];
    public array $acked = [];
    public array $nacked = [];
    private array $jobs = [];

    public function isHealthy(): bool
    {
        return true;
    }

    public function push(Job $job, string $queue = 'default'): bool
    {
        $this->pushed[] = ['job' => $job, 'queue' => $queue];
        $this->jobs[$queue][] = $job;
        return true;
    }

    public function pop(string $queue = 'default'): ?Job
    {
        return array_shift($this->jobs[$queue]) ?? null;
    }

    public function ack(Job $job, string $queue = 'default'): bool
    {
        $this->acked[] = ['job' => $job, 'queue' => $queue];
        return true;
    }

    public function nack(Job $job, string $queue = 'default', int $delaySeconds = 0): bool
    {
        $this->nacked[] = ['job' => $job, 'queue' => $queue, 'delay' => $delaySeconds];
        $this->push($job, $queue);
        return true;
    }

    public function reclaimExpired(string $queue = 'default', int $leaseSeconds = 60): int
    {
        return 0;
    }

    public function size(string $queue = 'default'): int
    {
        return count($this->jobs[$queue] ?? []);
    }

    public function clear(string $queue = 'default'): bool
    {
        $this->jobs[$queue] = [];
        return true;
    }
}

final class QueueReliabilityAndWorkerTest extends TestCase
{
    public function testWorkerProcessesAndAcksJob(): void
    {
        TestSuccessfulJob::$executed = false;
        $driver = new InMemoryAckableQueueDriver();
        $job = new TestSuccessfulJob();
        $driver->push($job, 'default');

        $serializer = new PhpJobSerializer([TestSuccessfulJob::class, TestFailingJob::class]);
        $failedJobs = $this->createMock(FailedJobRepositoryInterface::class);
        $logger = $this->createMock(Logger::class);

        $worker = new Worker($driver, $failedJobs, $serializer, $logger);
        $result = $worker->processNextJob('default');

        $this->assertTrue($result);
        $this->assertTrue(TestSuccessfulJob::$executed);
        $this->assertCount(1, $driver->acked);
    }

    public function testWorkerNacksOnRetryableFailure(): void
    {
        $driver = new InMemoryAckableQueueDriver();
        $job = new TestFailingJob();
        $job->attempts = 0;
        $job->maxTries = 3;
        $driver->push($job, 'default');

        $serializer = new PhpJobSerializer([TestSuccessfulJob::class, TestFailingJob::class]);
        $failedJobs = $this->createMock(FailedJobRepositoryInterface::class);
        $logger = $this->createMock(Logger::class);

        $worker = new Worker($driver, $failedJobs, $serializer, $logger);
        $result = $worker->processNextJob('default');

        $this->assertFalse($result);
        $this->assertCount(1, $driver->nacked);
        $this->assertCount(0, $driver->acked);
    }

    public function testWorkerAcksAndRecordsFailedOnExhaustedRetries(): void
    {
        $driver = new InMemoryAckableQueueDriver();
        $job = new TestFailingJob();
        $job->attempts = 1;
        $job->maxTries = 2;
        $driver->push($job, 'default');

        $serializer = new PhpJobSerializer([TestSuccessfulJob::class, TestFailingJob::class]);
        $failedJobs = $this->createMock(FailedJobRepositoryInterface::class);
        $failedJobs->expects($this->once())->method('save')->with($this->isInstanceOf(FailedJob::class));
        $logger = $this->createMock(Logger::class);

        $worker = new Worker($driver, $failedJobs, $serializer, $logger);
        $result = $worker->processNextJob('default');

        $this->assertFalse($result);
        $this->assertCount(1, $driver->acked);
    }
}
