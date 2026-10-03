<?php

declare(strict_types=1);

namespace App\Domain\Events;

use DateTimeImmutable;

final class ThreadMovedEvent implements DomainEventInterface
{
    private DateTimeImmutable $occurredOn;

    public function __construct(
        public int $threadId,
        public int $sourceCategoryId,
        public int $targetCategoryId,
        public int $movedBy
    ) {
        $this->occurredOn = new DateTimeImmutable();
    }

    public function getEventName(): string
    {
        return 'thread.moved';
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
