<?php

declare(strict_types=1);

namespace App\Domain\Events;

class ThreadLockedEvent implements DomainEventInterface
{
    private \DateTimeImmutable $occurredOn;
    private bool $stopped = false;

    public function __construct(
        public int $threadId,
        public int $lockedBy,
        public string $reason = ''
    ) {
        $this->occurredOn = new \DateTimeImmutable();
    }

    public function getEventName(): string
    {
        return 'thread.locked';
    }

    public function getOccurredOn(): \DateTimeImmutable
    {
        return $this->occurredOn;
    }

    public function isPropagationStopped(): bool
    {
        return $this->stopped;
    }
}

