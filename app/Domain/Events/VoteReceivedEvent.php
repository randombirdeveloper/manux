<?php

declare(strict_types=1);

namespace App\Domain\Events;

class VoteReceivedEvent implements DomainEventInterface
{
    private \DateTimeImmutable $occurredOn;
    private bool $stopped = false;

    public function __construct(
        public int $voterId,
        public string $targetType,
        public int $targetId,
        public int $targetUserId,
        public int $value
    ) {
        $this->occurredOn = new \DateTimeImmutable();
    }

    public function getEventName(): string
    {
        return 'vote.received';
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

