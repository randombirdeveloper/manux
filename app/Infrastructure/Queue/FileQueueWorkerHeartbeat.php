<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue;

use App\Application\Contracts\QueueWorkerHeartbeatInterface;
use RuntimeException;

final class FileQueueWorkerHeartbeat implements QueueWorkerHeartbeatInterface
{
    public function __construct(private readonly string $path)
    {
    }

    public function record(string $queue, string $status, int $processedJobs, int $memoryBytes): void
    {
        $directory = dirname($this->path);
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException(__('queue.heartbeat_failed'));
        }
        $payload = json_encode([
            'queue' => $queue,
            'status' => $status,
            'processed_jobs' => $processedJobs,
            'memory_bytes' => $memoryBytes,
            'recorded_at' => date(DATE_ATOM),
            'recorded_at_epoch' => time(),
        ], JSON_THROW_ON_ERROR);
        $temporaryPath = $this->path . '.' . bin2hex(random_bytes(8));
        if (file_put_contents($temporaryPath, $payload, LOCK_EX) === false || !rename($temporaryPath, $this->path)) {
            if (is_file($temporaryPath)) {
                unlink($temporaryPath);
            }
            throw new RuntimeException(__('queue.heartbeat_failed'));
        }
    }

    public function latest(): ?array
    {
        if (!is_file($this->path)) {
            return null;
        }
        $contents = file_get_contents($this->path);
        if ($contents === false) {
            return null;
        }
        $payload = json_decode($contents, true);
        return is_array($payload) ? $payload : null;
    }
}
