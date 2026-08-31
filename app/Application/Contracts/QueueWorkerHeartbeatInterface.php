<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface QueueWorkerHeartbeatInterface
{
    public function record(string $queue, string $status, int $processedJobs, int $memoryBytes): void;

    public function latest(): ?array;
}
