<?php

declare(strict_types=1);

namespace App\Domain\Events;

final class SolutionAcceptedEvent implements DomainEventInterface
{
    private \DateTimeImmutable $occurredOn;

    public function __construct(
        public int $threadId,
        public int $postId,
        public int $acceptedBy,
        public int $answerAuthorId
    ) {
        $this->occurredOn = new \DateTimeImmutable();
    }

    public function getEventName(): string
    {
        return 'thread.solution_accepted';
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
