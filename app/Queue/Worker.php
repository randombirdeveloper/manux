<?php

declare(strict_types=1);

namespace App\Queue;

use App\Database\Connection;
use App\Logging\Logger;
use PDO;

class Worker
{
    private QueueInterface $queueDriver;
    private Connection $connection;
    private Logger $logger;
    private bool $shouldQuit = false;

    public function __construct(QueueInterface $queueDriver, ?Connection $connection = null, ?Logger $logger = null)
    {
        $this->queueDriver = $queueDriver;
        $this->connection = $connection ?? new Connection();
        $this->logger = $logger ?? new Logger();

        if (extension_loaded('pcntl')) {
            pcntl_signal(SIGTERM, function () {
                $this->shouldQuit = true;
            });
            pcntl_signal(SIGINT, function () {
                $this->shouldQuit = true;
            });
        }
    }

    public function work(string $queue = 'default', int $sleep = 1, int $maxJobs = 0): void
    {
        $jobsProcessed = 0;

        while (!$this->shouldQuit) {
            if (extension_loaded('pcntl')) {
                pcntl_signal_dispatch();
            }

            $processed = $this->processNextJob($queue);

            if ($processed) {
                $jobsProcessed++;
                if ($maxJobs > 0 && $jobsProcessed >= $maxJobs) {
                    break;
                }
            } else {
                sleep($sleep);
            }
        }
    }

    public function processNextJob(string $queue = 'default'): bool
    {
        $job = $this->queueDriver->pop($queue);
        if ($job === null) {
            return false;
        }

        $job->attempts++;

        try {
            $job->handle();
            $this->logger->info(__('queue.job_processed'));
            return true;
        } catch (\Throwable $e) {
            $this->logger->error(__('errors.job_failed'), [
                'job' => get_class($job),
                'attempts' => $job->attempts,
                'max_tries' => $job->maxTries,
                'error' => $e->getMessage(),
            ]);

            if ($job->attempts < $job->maxTries) {
                $backoffSeconds = (int)pow(2, $job->attempts);
                if (property_exists($job, 'delay')) {
                    $job->delay = $backoffSeconds;
                }
                $this->queueDriver->push($job, $queue);
            } else {
                $job->failed($e);
                $this->recordFailedJob($queue, $job, $e);
            }

            return false;
        }
    }

    public function retryFailedJob(int $id): bool
    {
        try {
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->prepare("SELECT * FROM failed_jobs WHERE id = :id");
            if ($stmt === false) {
                return false;
            }

            $stmt->execute(['id' => $id]);
            $failed = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!is_array($failed)) {
                return false;
            }

            $rawPayload = (string)($failed['payload'] ?? '');
            $job = @unserialize($rawPayload, ['allowed_classes' => true]);
            if ($job instanceof Job) {
                $job->attempts = 0;
                $this->queueDriver->push($job, (string)($failed['queue'] ?? 'default'));
                $delStmt = $pdo->prepare("DELETE FROM failed_jobs WHERE id = :id");
                if ($delStmt !== false) {
                    $delStmt->execute(['id' => $id]);
                }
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
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->prepare("DELETE FROM failed_jobs");
            if ($stmt === false) {
                return 0;
            }

            $stmt->execute();
            return (int)$stmt->rowCount();
        } catch (\Throwable $e) {
            $this->logger->error(__('queue.purge_failed'), ['error' => $e->getMessage()]);
            return 0;
        }
    }

    private function recordFailedJob(string $queue, Job $job, \Throwable $e): void
    {
        try {
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->prepare("INSERT INTO failed_jobs (queue, payload, exception, failed_at) VALUES (:queue, :payload, :exception, :failed_at)");
            if ($stmt !== false) {
                $stmt->execute([
                    'queue' => $queue,
                    'payload' => serialize($job),
                    'exception' => $e->getMessage() . "\n" . $e->getTraceAsString(),
                    'failed_at' => date('Y-m-d H:i:s'),
                ]);
            }
        } catch (\Throwable $ex) {
            $this->logger->critical(__('queue.record_failed'), ['error' => $ex->getMessage()]);
        }
    }
}
