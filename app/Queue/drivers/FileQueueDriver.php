<?php

declare(strict_types=1);

namespace App\Queue\drivers;

use App\Queue\AckableQueueInterface;
use App\Queue\Job;
use App\Queue\JobSerializerInterface;
use App\Queue\PhpJobSerializer;
use App\Queue\QueueInterface;
use Throwable;

class FileQueueDriver implements QueueInterface, AckableQueueInterface
{
    private string $storageDir;
    private JobSerializerInterface $serializer;
    private array $reservedFiles = [];

    public function __construct(?string $storageDir = null, ?JobSerializerInterface $serializer = null)
    {
        $this->storageDir = $storageDir ?? \App\Core\Path::storage('queue');
        $this->serializer = $serializer ?? (function_exists('app') && app()->has(JobSerializerInterface::class) ? app(JobSerializerInterface::class) : new PhpJobSerializer());

        if (!is_dir($this->storageDir)) {
            @mkdir($this->storageDir, 0755, true);
        }
    }

    public function isHealthy(): bool
    {
        return is_dir($this->storageDir) && is_writable($this->storageDir);
    }

    public function push(Job $job, string $queue = 'default'): bool
    {
        $safeQueue = $this->sanitizeQueueName($queue);
        $queueDir = $this->resolveQueueDir($safeQueue);

        $availableAt = $job->availableAt > 0 ? $job->availableAt : time();
        $jobId = bin2hex(random_bytes(12));

        $tmpFile = $queueDir . DIRECTORY_SEPARATOR . sprintf('%020d', $availableAt) . '_' . $jobId . '.tmp';
        $jobFile = $queueDir . DIRECTORY_SEPARATOR . sprintf('%020d', $availableAt) . '_' . $jobId . '.job';

        $payload = $this->serializer->encode($job);
        if (file_put_contents($tmpFile, $payload, LOCK_EX) === false) {
            return false;
        }

        return rename($tmpFile, $jobFile);
    }

    public function pop(string $queue = 'default'): ?Job
    {
        $safeQueue = $this->sanitizeQueueName($queue);
        $this->reclaimExpired($safeQueue, 60);

        $queueDir = $this->resolveQueueDir($safeQueue);
        $reservedDir = $this->resolveReservedDir($safeQueue);

        $files = glob($queueDir . DIRECTORY_SEPARATOR . '*.job') ?: [];
        if (empty($files)) {
            return null;
        }

        sort($files);
        $now = time();

        foreach ($files as $file) {
            $baseName = basename($file);
            $parts = explode('_', $baseName, 2);
            $availableAt = (int)($parts[0] ?? 0);

            if ($availableAt > $now) {
                continue;
            }

            $reservedFile = $reservedDir . DIRECTORY_SEPARATOR . sprintf('%020d', $now) . '_' . $baseName;
            if (!@rename($file, $reservedFile)) {
                continue;
            }

            $content = file_get_contents($reservedFile);
            if ($content === false) {
                @unlink($reservedFile);
                continue;
            }

            try {
                $job = $this->serializer->decode($content);
                if ($job === null) {
                    @unlink($reservedFile);
                    continue;
                }

                $jobHash = spl_object_hash($job);
                $this->reservedFiles[$jobHash] = [
                    'queue' => $safeQueue,
                    'file' => $reservedFile,
                ];

                return $job;
            } catch (Throwable) {
                @unlink($reservedFile);
                continue;
            }
        }

        return null;
    }

    public function ack(Job $job, string $queue = 'default'): bool
    {
        $jobHash = spl_object_hash($job);
        if (isset($this->reservedFiles[$jobHash])) {
            $reservedPath = $this->reservedFiles[$jobHash]['file'];
            unset($this->reservedFiles[$jobHash]);
            if (file_exists($reservedPath)) {
                return @unlink($reservedPath);
            }
            return true;
        }

        return true;
    }

    public function nack(Job $job, string $queue = 'default', int $delaySeconds = 0): bool
    {
        $this->ack($job, $queue);
        $job->releaseAfter($delaySeconds);
        return $this->push($job, $queue);
    }

    public function reclaimExpired(string $queue = 'default', int $leaseSeconds = 60): int
    {
        $safeQueue = $this->sanitizeQueueName($queue);
        $queueDir = $this->resolveQueueDir($safeQueue);
        $reservedDir = $this->resolveReservedDir($safeQueue);

        $reservedFiles = glob($reservedDir . DIRECTORY_SEPARATOR . '*.job') ?: [];
        if (empty($reservedFiles)) {
            return 0;
        }

        $now = time();
        $reclaimed = 0;

        foreach ($reservedFiles as $file) {
            $baseName = basename($file);
            $parts = explode('_', $baseName, 3);
            $reservedAt = (int)($parts[0] ?? 0);
            if ($reservedAt + $leaseSeconds <= $now) {
                $targetFile = $queueDir . DIRECTORY_SEPARATOR . sprintf('%020d', $now) . '_' . bin2hex(random_bytes(6)) . '.job';
                if (@rename($file, $targetFile)) {
                    $reclaimed++;
                }
            }
        }

        return $reclaimed;
    }

    public function size(string $queue = 'default'): int
    {
        $safeQueue = $this->sanitizeQueueName($queue);
        $queueDir = $this->resolveQueueDir($safeQueue);
        $files = glob($queueDir . DIRECTORY_SEPARATOR . '*.job') ?: [];
        return count($files);
    }

    public function clear(string $queue = 'default'): bool
    {
        $safeQueue = $this->sanitizeQueueName($queue);
        $queueDir = $this->resolveQueueDir($safeQueue);
        $reservedDir = $this->resolveReservedDir($safeQueue);

        foreach ([$queueDir, $reservedDir] as $dir) {
            $files = glob($dir . DIRECTORY_SEPARATOR . '*') ?: [];
            foreach ($files as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
        }

        return true;
    }

    private function sanitizeQueueName(string $queue): string
    {
        $sanitized = preg_replace('/[^a-z0-9_-]/', '', strtolower($queue));
        return ($sanitized !== null && $sanitized !== '') ? $sanitized : 'default';
    }

    private function resolveQueueDir(string $queue): string
    {
        $dir = $this->storageDir . DIRECTORY_SEPARATOR . $queue;
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    private function resolveReservedDir(string $queue): string
    {
        $dir = $this->storageDir . DIRECTORY_SEPARATOR . $queue . DIRECTORY_SEPARATOR . 'reserved';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }
}
