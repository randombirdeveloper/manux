<?php

declare(strict_types=1);

namespace App\Domain\Events;

use App\Shared\Domain\Event\DomainEventInterface;
use DateTimeImmutable;

final class PostReactedEvent implements DomainEventInterface
{
    private DateTimeImmutable $occurredAt;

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
}
