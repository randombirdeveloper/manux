<?php

declare(strict_types=1);

namespace App\Queue;

interface QueueInterface
{
    public function isHealthy(): bool;

    public function push(Job $job, string $queue = 'default'): bool;
    public function pop(string $queue = 'default'): ?Job;
    public function size(string $queue = 'default'): int;
    public function clear(string $queue = 'default'): bool;
}
