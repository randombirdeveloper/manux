<?php

declare(strict_types=1);

namespace App\Domain\Events;

use DateTimeImmutable;

final class ThreadsMergedEvent implements DomainEventInterface
{
    private DateTimeImmutable $occurredOn;

    public function __construct(
        public int $sourceThreadId,
        public int $targetThreadId,
        public int $mergedBy
    ) {
        $this->occurredOn = new DateTimeImmutable();
    }

    public function getEventName(): string
    {
        return 'threads.merged';
    }

    public function getOccurredOn(): DateTimeImmutable
    {
        return $this->occurredOn;
    }

    public function isPropagationStopped(): bool
    {
        return false;
    }
}
