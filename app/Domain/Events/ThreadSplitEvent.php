<?php

declare(strict_types=1);

namespace App\Domain\Events;

use DateTimeImmutable;

final class ThreadSplitEvent implements DomainEventInterface
{
    private DateTimeImmutable $occurredOn;

    public function __construct(
        public int $sourceThreadId,
        public int $newThreadId,
        public array $movedPostIds,
        public int $splitBy
    ) {
        $this->occurredOn = new DateTimeImmutable();
    }

    public function getEventName(): string
    {
        return 'thread.split';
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
