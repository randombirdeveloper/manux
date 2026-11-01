<?php

declare(strict_types=1);

namespace App\Domain\Events;

use DateTimeImmutable;

final class PostReactedEvent implements DomainEventInterface
{
    private DateTimeImmutable $occurredAt;
    private bool $stopped = false;

    public function __construct(
        public readonly int $postId,
        public readonly int $userId,
        public readonly string $reactionType,
        public readonly int $authorId = 0,
        public readonly int $threadId = 0,
        public readonly int $tenantId = 1,
        ?DateTimeImmutable $occurredAt = null
    ) {
        $this->occurredAt = $occurredAt ?? new DateTimeImmutable();
    }

    public function occurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }

    public function getEventName(): string
    {
        return 'post.reacted';
    }

    public function getOccurredOn(): DateTimeImmutable
    {
        return $this->occurredAt;
    }

    public function isPropagationStopped(): bool
    {
        return $this->stopped;
    }
}
