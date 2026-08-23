<?php

declare(strict_types=1);

namespace App\Queue;

use App\Database\Connection;
use App\Logging\Logger;

class Worker
{
    private QueueInterface $queueDriver;
    private Connection $connection;
    private Logger $logger;

    public function __construct(QueueInterface $queueDriver, ?Connection $connection = null, ?Logger $logger = null)
    {
        $this->queueDriver = $queueDriver;
        $this->connection = $connection ?? new Connection();
        $this->logger = $logger ?? new Logger();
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
            $this->logger->error(__('error.job_failed'), [
                'job' => get_class($job),
                'attempts' => $job->attempts,
                'max_tries' => $job->maxTries,
                'error' => $e->getMessage(),
            ]);

            if ($job->attempts < $job->maxTries) {
                // Re-queue for retry with backoff
                $this->queueDriver->push($job, $queue);
            } else {
                // Exceeded max attempts: log to failed_jobs DLQ table
                $job->failed($e);
                $this->recordFailedJob($queue, $job, $e);
            }

            return false;
        }
    }

    private function recordFailedJob(string $queue, Job $job, \Throwable $e): void
    {
        try {
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->prepare("INSERT INTO failed_jobs (queue, payload, exception, failed_at) VALUES (:queue, :payload, :exception, :failed_at)");
            $stmt->execute([
                'queue' => $queue,
                'payload' => serialize($job),
                'exception' => $e->getMessage() . "\n" . $e->getTraceAsString(),
                'failed_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $ex) {
            $this->logger->critical("Failed to insert into failed_jobs table: " . $ex->getMessage());
        }
    }
}
