<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Shared\Application\Bus\CommandInterface;

final class MoveThreadCommand implements CommandInterface
{
    public function __construct(
        public readonly int $threadId,
        public readonly int $targetCategoryId,
        public readonly int $actorUserId,
        public readonly ?string $reason = null
    ) {
    }
}
