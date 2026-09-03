<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Reaction;

use App\Shared\Application\Bus\CommandInterface;

final class RemovePostReactionCommand implements CommandInterface
{
    public function __construct(
        public int $tenantId,
        public int $postId,
        public int $userId,
        public string $reactionType
    ) {
    }
}
