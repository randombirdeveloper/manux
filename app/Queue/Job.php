<?php

declare(strict_types=1);

namespace App\Queue;

abstract class Job
{
    public int $attempts = 0;
    public int $maxTries = 3;
    public int $backoffSeconds = 5;
    public ?string $queue = 'default';
    public int $availableAt = 0;
    public int $timeout = 60;
    public ?string $reservationPayload = null;

    abstract public function handle(): void;

    public function attempts(): int
    {
        return $this->attempts;
    }

    public function releaseAfter(int $seconds): static
    {
        $this->availableAt = time() + max(0, $seconds);
        return $this;
    }

    public function failed(\Throwable $exception): void
    {

    }
}
