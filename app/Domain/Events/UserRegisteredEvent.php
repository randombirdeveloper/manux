<?php

declare(strict_types=1);

namespace App\Domain\Events;

class UserRegisteredEvent implements DomainEventInterface
{
    private \DateTimeImmutable $occurredOn;
    private bool $stopped = false;

    public function __construct(
        public int $userId,
        public string $username,
        public string $email
    ) {
        $this->occurredOn = new \DateTimeImmutable();
    }

    public function getEventName(): string
    {
        return 'user.registered';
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

