<?php

declare(strict_types=1);

namespace App\Queue\drivers;

use App\Queue\Job;
use App\Queue\QueueInterface;

class SyncQueueDriver implements QueueInterface
{
    public function isHealthy(): bool
    {
        return true;
    }

    public function push(Job $job, string $queue = 'default'): bool
    {
        $job->attempts++;
        $job->handle();
        return true;
    }

    public function pop(string $queue = 'default'): ?Job
    {
        return null;
    }

    public function size(string $queue = 'default'): int
    {
        return 0;
    }

    public function clear(string $queue = 'default'): bool
    {
        return true;
    }
}
