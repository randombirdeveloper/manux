<?php

declare(strict_types=1);

namespace App\Queue\drivers;

use App\Queue\Job;
use App\Queue\JobSerializerInterface;
use App\Queue\QueueInterface;

class FileQueueDriver implements QueueInterface
{
    private string $storageDir;
    private JobSerializerInterface $serializer;

    public function __construct(?string $storageDir = null, ?JobSerializerInterface $serializer = null)
    {
        $this->storageDir = $storageDir ?? __DIR__ . '/../../../storage/queue';
        $this->serializer = $serializer ?? app(JobSerializerInterface::class);
        if (!is_dir($this->storageDir)) {
            try {
                mkdir($this->storageDir, 0755, true);
            } catch (\Throwable $e) {
                error_log($e->getMessage());
            }
        }
    }

    public function isHealthy(): bool
    {
        return is_dir($this->storageDir) && is_writable($this->storageDir);
    }

    public function push(Job $job, string $queue = 'default'): bool
    {
        $queueDir = $this->storageDir . '/' . $queue;
        if (!is_dir($queueDir)) {
            try {
                mkdir($queueDir, 0755, true);
            } catch (\Throwable $e) {
                error_log($e->getMessage());
            }
        }

        $availableAt = $job->availableAt > 0 ? $job->availableAt : time();
        $fileName = $queueDir . '/' . sprintf('%020d', $availableAt) . '_' . bin2hex(random_bytes(8)) . '.job';
        return file_put_contents($fileName, $this->serializer->encode($job), LOCK_EX) !== false;
    }

    public function pop(string $queue = 'default'): ?Job
    {
        $queueDir = $this->storageDir . '/' . $queue;
        if (!is_dir($queueDir)) {
            return null;
        }

        $files = glob($queueDir . '/*.job');
        if (empty($files)) {
            return null;
        }

        sort($files);
        foreach ($files as $file) {
            $content = file_get_contents($file);
            if ($content === false) {
                continue;
            }
            $job = $this->serializer->decode($content);
            if ($job === null) {
                unlink($file);
                continue;
            }
            if ($job->availableAt > time()) {
                return null;
            }
            unlink($file);
            return $job;
        }

        return null;
    }

    public function size(string $queue = 'default'): int
    {
        $queueDir = $this->storageDir . '/' . $queue;
        if (!is_dir($queueDir)) {
            return 0;
        }
        $files = glob($queueDir . '/*.job');
        return is_array($files) ? count($files) : 0;
    }

    public function clear(string $queue = 'default'): bool
    {
        $queueDir = $this->storageDir . '/' . $queue;
        if (!is_dir($queueDir)) {
            return true;
        }
        $files = glob($queueDir . '/*.job');
        if (is_array($files)) {
            foreach ($files as $file) {
                if (is_file($file)) {
                    try {
                        unlink($file);
                    } catch (\Throwable $e) {
                        error_log($e->getMessage());
                    }
                }
            }
        }
        return true;
    }
}
