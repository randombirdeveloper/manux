<?php

declare(strict_types=1);

namespace App\Queue;

use App\Modules\Operations\Domain\Repository\FailedJobRepositoryInterface;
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
    private int $maxBackoffSeconds = 3600;
    private int $defaultTimeoutSeconds = 60;
    private bool $deadLetterQueueEnabled = true;
    private string $deadLetterQueue = 'dead_letter';

    public function __construct(
        QueueInterface $queueDriver,
        ?FailedJobRepositoryInterface $failedJobs = null,
        ?JobSerializerInterface $serializer = null,
        ?Logger $logger = null,
        private readonly ?QueueWorkerHeartbeatInterface $heartbeat = null
    ) {
        $container = \App\Core\Container::getInstance();
        $this->queueDriver = $queueDriver;
        $this->failedJobs = $failedJobs ?? ($container->has(FailedJobRepositoryInterface::class) ? $container->get(FailedJobRepositoryInterface::class) : new \App\Infrastructure\Persistence\EntityFailedJobRepository(new \App\Database\EntityManager()));
        $this->serializer = $serializer ?? ($container->has(JobSerializerInterface::class) ? $container->get(JobSerializerInterface::class) : new PhpJobSerializer());
        $this->logger = $logger ?? ($container->has(Logger::class) ? $container->get(Logger::class) : new Logger());

        if (extension_loaded('pcntl')) {
            pcntl_signal(SIGTERM, function (): void {
                $this->shouldQuit = true;
            });
            pcntl_signal(SIGINT, function (): void {
                $this->shouldQuit = true;
            });
        }
    }

    public function setMaxBackoffSeconds(int $seconds): self
    {
        $this->maxBackoffSeconds = max(1, $seconds);
        return $this;
    }
    public function getMaxBackoffSeconds(): int
    {
        return $this->maxBackoffSeconds;
    }
    public function setDefaultTimeout(int $seconds): self
    {
        $this->defaultTimeoutSeconds = max(1, $seconds);
        return $this;
    }
    public function getDefaultTimeout(): int
    {
        return $this->defaultTimeoutSeconds;
    }
    public function setDeadLetterQueue(bool $enabled, string $queueName = 'dead_letter'): self
    {
        $this->deadLetterQueueEnabled = $enabled;
        $this->deadLetterQueue = $queueName;
        return $this;
    }
    public function isDeadLetterQueueEnabled(): bool
    {
        return $this->deadLetterQueueEnabled;
    }
    public function getDeadLetterQueue(): string
    {
        return $this->deadLetterQueue;
    }

    public function work(string|array $queue = 'default', int $sleep = 1, int $maxJobs = 0, int $maxSeconds = 0, int $maxMemoryMegabytes = 0): void
    {
        $jobsProcessed = 0;
        $startedAt = microtime(true);
        $queueLabel = is_array($queue) ? implode(',', $queue) : $queue;
        $this->recordHeartbeat($queueLabel, 'running', $jobsProcessed);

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

            $this->recordHeartbeat($queueLabel, $processed ? 'working' : 'idle', $jobsProcessed);
            if ($maxJobs > 0 && $jobsProcessed >= $maxJobs) {
                break;
            }
            if ($maxSeconds > 0 && microtime(true) - $startedAt >= $maxSeconds) {
                break;
            }
            if ($maxMemoryMegabytes > 0 && $this->memoryExceeded($maxMemoryMegabytes)) {
                $this->logger->warning(__('queue.memory_limit_exceeded'), ['memory_bytes' => memory_get_usage(true)]);
                $this->stop();
                break;
            }
        }

        $this->logger->info(__('queue.worker_stopped_gracefully'), ['jobs_processed' => $jobsProcessed]);
        $this->recordHeartbeat($queueLabel, 'stopped', $jobsProcessed);
    }

    public function stop(): void
    {
        $this->shouldQuit = true;
    }

    public function shouldQuit(): bool
    {
        return $this->shouldQuit;
    }

    public function memoryExceeded(int $maxMemoryMegabytes): bool
    {
        return $maxMemoryMegabytes > 0 && memory_get_usage(true) >= $maxMemoryMegabytes * 1024 * 1024;
    }

    public function processNextJob(string|array $queue = 'default'): bool
    {
        $queues = is_array($queue) ? $queue : array_filter(array_map('trim', explode(',', $queue)));
        $queues = empty($queues) ? ['default'] : $queues;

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
        $jobTimeout = $job->timeout > 0 ? $job->timeout : $this->defaultTimeoutSeconds;
        $hasPcntl = extension_loaded('pcntl') && function_exists('pcntl_alarm') && function_exists('pcntl_signal');
        $timeoutTriggered = false;

        if ($hasPcntl) {
            pcntl_signal(SIGALRM, static function () use (&$timeoutTriggered): void {
                $timeoutTriggered = true;
            });
            pcntl_alarm($jobTimeout);
        }

        try {
            $job->handle();

            if ($hasPcntl) {
                pcntl_signal_dispatch();
                if ($timeoutTriggered) {
                    throw new JobTimeoutException((string)__('queue.job_timed_out', ['seconds' => $jobTimeout]));
                }
            }

            if ($this->queueDriver instanceof AckableQueueInterface) {
                $this->queueDriver->ack($job, $targetQueue);
            }
            if (class_exists(\App\Metrics\MetricsCollector::class)) {
                \App\Metrics\MetricsCollector::incrementCounter('queue_jobs_processed_total');
            }
            $this->logger->info(__('queue.job_processed'));
            return true;
        } catch (\Throwable $e) {
            $this->handleJobFailure($job, $targetQueue, $e);
            return false;
        } finally {
            if ($hasPcntl) {
                pcntl_alarm(0);
            }
            $this->resetWorkerContext();
        }
    }

    private function handleJobFailure(Job $job, string $targetQueue, \Throwable $e): void
    {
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
            $exponential = (int)pow(2, min(20, max(0, $job->attempts - 1)));
            $backoffSeconds = min($this->maxBackoffSeconds, max(0, $job->backoffSeconds * $exponential));
            if ($this->queueDriver instanceof AckableQueueInterface) {
                $requeued = $this->queueDriver->nack($job, $targetQueue, $backoffSeconds);
            } else {
                $job->releaseAfter($backoffSeconds);
                $requeued = $this->queueDriver->push($job, $targetQueue);
            }
            if (!$requeued) {
                $this->logger->critical(__('errors.job_failed'), ['job' => get_class($job), 'attempts' => $job->attempts]);
            }
        } else {
            if ($this->queueDriver instanceof AckableQueueInterface) {
                $this->queueDriver->ack($job, $targetQueue);
            }
            $job->failed($e);
            $this->recordFailedJob($targetQueue, $job, $e);
            if ($this->deadLetterQueueEnabled && $targetQueue !== $this->deadLetterQueue) {
                $this->queueDriver->push($job, $this->deadLetterQueue);
                $this->logger->warning((string)__('queue.job_sent_to_dlq'), ['job' => get_class($job), 'dlq' => $this->deadLetterQueue]);
            }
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

    private function resetWorkerContext(): void
    {
        if (function_exists('app') && app()->has(\App\Database\EntityManager::class)) {
            app(\App\Database\EntityManager::class)->clear();
        }
        \App\Tenancy\TenantContext::reset();
        if (class_exists(\App\Core\Container::class)) {
            \App\Core\Container::getInstance()->forgetScoped();
        }
    }
}
