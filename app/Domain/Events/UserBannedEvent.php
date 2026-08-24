<?php

declare(strict_types=1);

namespace App\Domain\Events;

class UserBannedEvent implements DomainEventInterface
{
    private \DateTimeImmutable $occurredOn;
    private bool $stopped = false;

    public function __construct(
        public int $userId,
        public int $bannedBy,
        public string $reason
    ) {
        $this->occurredOn = new \DateTimeImmutable();
    }

    public function getEventName(): string
    {
        return 'user.banned';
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

