<?php

declare(strict_types=1);

namespace App\Queue;

interface AckableQueueInterface
{
    public function ack(Job $job, string $queue = 'default'): bool;

    public function nack(Job $job, string $queue = 'default', int $delaySeconds = 0): bool;

    public function reclaimExpired(string $queue = 'default', int $leaseSeconds = 60): int;
}
