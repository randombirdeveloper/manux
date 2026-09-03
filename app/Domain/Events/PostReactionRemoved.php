<?php

declare(strict_types=1);

namespace App\Domain\Events;

use App\Shared\Domain\Event\DomainEventInterface;
use DateTimeImmutable;

final class PostReactionRemoved implements DomainEventInterface
{
    private DateTimeImmutable $occurredAt;

    public function __construct(
        public int $tenantId,
        public int $postId,
        public int $userId,
        public string $reactionType,
        ?DateTimeImmutable $occurredAt = null
    ) {
        $this->occurredAt = $occurredAt ?? new DateTimeImmutable();
    }

    public function occurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
