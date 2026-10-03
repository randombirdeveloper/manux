<?php

declare(strict_types=1);

namespace App\Domain\Events;

class ThreadPublishedEvent implements DomainEventInterface
{
    private \DateTimeImmutable $occurredOn;
    private bool $stopped = false;

    public function __construct(
        public int $threadId,
        public int $categoryId,
        public int $authorId
    ) {
        $this->occurredOn = new \DateTimeImmutable();
    }

    public function getEventName(): string
    {
        return 'thread.published';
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
