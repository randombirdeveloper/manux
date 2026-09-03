<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Reaction;

final class ReactToPostCommand
{
    public function __construct(
        public readonly int $postId,
        public readonly int $userId,
        public readonly string $reactionType,
        public readonly int $tenantId = 1
    ) {
    }
}
