<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Modules\Operations\Domain\Repository\FailedJobRepositoryInterface;
use App\Domain\Entities\FailedJob;
use App\Logging\Logger;
use App\Queue\Job;
use App\Queue\PhpJobSerializer;
use App\Queue\QueueInterface;
use App\Queue\Worker;
use PHPUnit\Framework\TestCase;

final class QueueWorkerContractTest extends TestCase
{
    public function testWorkerProcessesJobsAndStopsAtMaxJobs(): void
    {
        $queue = new class () implements QueueInterface {
            public array $jobs = [];

            public function isHealthy(): bool
            {
                return true;
            }

            public function push(Job $job, string $queue = 'default'): bool
            {
                $this->jobs[] = $job;
                return true;
            }

            public function pop(string $queue = 'default'): ?Job
            {
                return array_shift($this->jobs);
            }

            public function size(string $queue = 'default'): int
            {
                return count($this->jobs);
            }

            public function clear(string $queue = 'default'): bool
            {
                $this->jobs = [];
                return true;
            }
        };

        $dummyJob = new class () extends Job {
            public bool $handled = false;
            public function handle(): void
            {
                $this->handled = true;
            }
        };

        $queue->push($dummyJob);

        $failedRepo = $this->createMock(FailedJobRepositoryInterface::class);
        $serializer = new PhpJobSerializer([$dummyJob::class]);
        $logger = $this->createMock(Logger::class);

        $worker = new Worker($queue, $failedRepo, $serializer, $logger);
        $worker->work('default', 0, 1, 5);

        $this->assertTrue($dummyJob->handled);
        $this->assertSame(0, $queue->size());
    }

    public function testWorkerStopsWhenMaxSecondsReached(): void
    {
        $queue = $this->createMock(QueueInterface::class);
        $queue->method('pop')->willReturn(null);

        $failedRepo = $this->createMock(FailedJobRepositoryInterface::class);
        $serializer = $this->createMock(\App\Queue\JobSerializerInterface::class);
        $logger = $this->createMock(Logger::class);

        $worker = new Worker($queue, $failedRepo, $serializer, $logger);
        $start = microtime(true);
        $worker->work('default', 0, 0, 1);
        $elapsed = microtime(true) - $start;

        $this->assertGreaterThanOrEqual(0.8, $elapsed);
    }

    public function testWorkerHandlesFailingJobAndRecordsFailedJob(): void
    {
        $failingJob = new class () extends Job {
            public int $maxTries = 1;
            public function handle(): void
            {
                throw new \RuntimeException('Job processing failed');
            }
        };

        $queue = new class () implements QueueInterface {
            public ?Job $job = null;

            public function isHealthy(): bool
            {
                return true;
            }

            public function push(Job $job, string $queue = 'default'): bool
            {
                $this->job = $job;
                return true;
            }

            public function pop(string $queue = 'default'): ?Job
            {
                $j = $this->job;
                $this->job = null;
                return $j;
            }

            public function size(string $queue = 'default'): int
            {
                return $this->job !== null ? 1 : 0;
            }

            public function clear(string $queue = 'default'): bool
            {
                $this->job = null;
                return true;
            }
        };

        $queue->push($failingJob);

        $failedRepo = new class () implements FailedJobRepositoryInterface {
            public array $failed = [];

            public function save(FailedJob $job): void
            {
                $this->failed[] = $job;
            }

            public function findById(int $id): ?FailedJob
            {
                return null;
            }

            public function findRecent(int $limit): array
            {
                return array_slice($this->failed, 0, $limit);
            }

            public function count(): int
            {
                return count($this->failed);
            }

            public function all(): array
            {
                return $this->failed;
            }

            public function delete(FailedJob $job): void
            {
            }

            public function purge(): int
            {
                $count = count($this->failed);
                $this->failed = [];
                return $count;
            }
        };

        $serializer = $this->createMock(\App\Queue\JobSerializerInterface::class);
        $serializer->method('encode')->willReturn('serialized-failing-job');
        $logger = $this->createMock(Logger::class);

        $worker = new Worker($queue, $failedRepo, $serializer, $logger);
        $worker->processNextJob('default');

        $this->assertCount(1, $failedRepo->failed);
        $this->assertSame('default', $failedRepo->failed[0]->queue);
        $this->assertStringContainsString('Job processing failed', $failedRepo->failed[0]->exception);
    }
}
