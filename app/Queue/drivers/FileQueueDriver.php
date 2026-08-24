<?php

declare(strict_types=1);

namespace App\Queue\drivers;

use App\Queue\Job;
use App\Queue\QueueInterface;

class FileQueueDriver implements QueueInterface
{
    private string $storageDir;

    public function __construct(?string $storageDir = null)
    {
        $this->storageDir = $storageDir ?? __DIR__ . '/../../../storage/queue';
        if (!is_dir($this->storageDir)) {
            @mkdir($this->storageDir, 0755, true);
        }
    }

    public function push(Job $job, string $queue = 'default'): bool
    {
        $queueDir = $this->storageDir . '/' . $queue;
        if (!is_dir($queueDir)) {
            @mkdir($queueDir, 0755, true);
        }

        $fileName = $queueDir . '/' . microtime(true) . '_' . bin2hex(random_bytes(4)) . '.job';
        return file_put_contents($fileName, serialize($job), LOCK_EX) !== false;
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
        $file = $files[0];

        $content = @file_get_contents($file);
        @unlink($file);

        if ($content === false) {
            return null;
        }

        $job = @unserialize($content, ['allowed_classes' => true]);
        return $job instanceof Job ? $job : null;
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
                @unlink($file);
            }
        }
        return true;
    }
}

