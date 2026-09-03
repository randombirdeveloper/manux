<?php

declare(strict_types=1);

namespace App\Domain\Events;

final class ThreadDeletedEvent implements DomainEventInterface
{
    private \DateTimeImmutable $occurredOn;

    public function __construct(
        public int $threadId,
        public int $deletedBy
    ) {
        $this->occurredOn = new \DateTimeImmutable();
    }

    public function getEventName(): string
    {
        return 'thread.deleted';
    }

    public function getOccurredOn(): \DateTimeImmutable
    {
        return $this->occurredOn;
    }

    public function isPropagationStopped(): bool
    {
        return false;
    }
}
