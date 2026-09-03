<?php

declare(strict_types=1);

namespace App\Queue;

use App\Application\Contracts\FailedJobRepositoryInterface;
use App\Application\Contracts\QueueWorkerHeartbeatInterface;
use App\Domain\Entities\FailedJob;
use App\Logging\Logger;

class Worker
{
    private QueueInterface $queueDriver;
    private FailedJobRepositoryInterface $failedJobs;
    private JobSerializerInterface $serializer;
    private Logger $logger;
    private bool $shouldQuit = false;

    public function __construct(
        QueueInterface $queueDriver,
        ?FailedJobRepositoryInterface $failedJobs = null,
        ?JobSerializerInterface $serializer = null,
        ?Logger $logger = null,
        private readonly ?QueueWorkerHeartbeatInterface $heartbeat = null
    )
    {
        $container = \App\Core\Container::getInstance();
        $this->queueDriver = $queueDriver;
        $this->failedJobs = $failedJobs ?? ($container->has(FailedJobRepositoryInterface::class) ? $container->get(FailedJobRepositoryInterface::class) : new \App\Infrastructure\Persistence\EntityFailedJobRepository(new \App\Database\EntityManager()));
        $this->serializer = $serializer ?? ($container->has(JobSerializerInterface::class) ? $container->get(JobSerializerInterface::class) : new PhpJobSerializer());
        $this->logger = $logger ?? ($container->has(Logger::class) ? $container->get(Logger::class) : new Logger());

        if (extension_loaded('pcntl')) {
            pcntl_signal(SIGTERM, function () {
                $this->shouldQuit = true;
            });
            pcntl_signal(SIGINT, function () {
                $this->shouldQuit = true;
            });
        }
    }

    public function work(
        string $queue = 'default',
        int $sleep = 1,
        int $maxJobs = 0,
        int $maxSeconds = 0,
        int $maxMemoryMegabytes = 0
    ): void
    {
        $jobsProcessed = 0;
        $startedAt = microtime(true);
        $this->recordHeartbeat($queue, 'running', $jobsProcessed);

        while (!$this->shouldQuit) {
            if (extension_loaded('pcntl')) {
                pcntl_signal_dispatch();
            }

            $processed = $this->processNextJob($queue);

            if ($processed) {
                $jobsProcessed++;
            } else {
                usleep(max(100000, $sleep * 1000000));
            }

            $this->recordHeartbeat($queue, $processed ? 'working' : 'idle', $jobsProcessed);
            if ($maxJobs > 0 && $jobsProcessed >= $maxJobs) {
                break;
            }
            if ($maxSeconds > 0 && microtime(true) - $startedAt >= $maxSeconds) {
                break;
            }
            if ($maxMemoryMegabytes > 0 && memory_get_usage(true) >= $maxMemoryMegabytes * 1024 * 1024) {
                break;
            }
        }

        $this->recordHeartbeat($queue, 'stopped', $jobsProcessed);
    }

    public function processNextJob(string $queue = 'default'): bool
    {
        $queues = array_filter(array_map('trim', explode(',', $queue)));
        if (empty($queues)) {
            $queues = ['default'];
        }

        $job = null;
        $targetQueue = 'default';
        foreach ($queues as $q) {
            $job = $this->queueDriver->pop($q);
            if ($job !== null) {
                $targetQueue = $q;
                break;
            }
        }

        if ($job === null) {
            return false;
        }

        $job->attempts++;

        try {
            $job->handle();
            if (class_exists(\App\Metrics\MetricsCollector::class)) {
                \App\Metrics\MetricsCollector::incrementCounter('queue_jobs_processed_total');
            }
            $this->logger->info(__('queue.job_processed'));
            return true;
        } catch (\Throwable $e) {
            if (class_exists(\App\Metrics\MetricsCollector::class)) {
                \App\Metrics\MetricsCollector::incrementCounter('queue_jobs_failed_total');
            }
            $this->logger->error(__('errors.job_failed'), [
                'job' => get_class($job),
                'attempts' => $job->attempts,
                'max_tries' => $job->maxTries,
                'error' => $e->getMessage(),
            ]);

            if ($job->attempts < $job->maxTries) {
                $backoffSeconds = max(0, $job->backoffSeconds * (int)pow(2, max(0, $job->attempts - 1)));
                $job->releaseAfter($backoffSeconds);
                $this->queueDriver->push($job, $targetQueue);
            } else {
                $job->failed($e);
                $this->recordFailedJob($targetQueue, $job, $e);
            }

            return false;
        }
    }

    public function retryFailedJob(int $id): bool
    {
        try {
            $failed = $this->failedJobs->findById($id);
            if ($failed === null) {
                return false;
            }

            $job = $this->serializer->decode($failed->payload);
            if ($job !== null) {
                $job->attempts = 0;
                $this->queueDriver->push($job, $failed->queue);
                $this->failedJobs->delete($failed);
                return true;
            }
        } catch (\Throwable $e) {
            $this->logger->error(__('queue.retry_failed'), ['error' => $e->getMessage()]);
        }

        return false;
    }

    public function purgeFailedJobs(): int
    {
        try {
            return $this->failedJobs->purge();
        } catch (\Throwable $e) {
            $this->logger->error(__('queue.purge_failed'), ['error' => $e->getMessage()]);
            return 0;
        }
    }

    private function recordFailedJob(string $queue, Job $job, \Throwable $e): void
    {
        try {
            $failedJob = new FailedJob();
            $failedJob->queue = $queue;
            $failedJob->payload = $this->serializer->encode($job);
            $failedJob->exception = $e->getMessage() . "\n" . $e->getTraceAsString();
            $failedJob->failed_at = date('Y-m-d H:i:s');
            $this->failedJobs->save($failedJob);
        } catch (\Throwable $ex) {
            $this->logger->critical(__('queue.record_failed'), ['error' => $ex->getMessage()]);
        }
    }

    private function recordHeartbeat(string $queue, string $status, int $processedJobs): void
    {
        if ($this->heartbeat === null) {
            return;
        }
        try {
            $this->heartbeat->record($queue, $status, $processedJobs, memory_get_usage(true));
        } catch (\Throwable $exception) {
            $this->logger->warning(__('queue.heartbeat_failed'), ['exception_type' => $exception::class]);
        }
    }
}
