<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Shared\Application\Bus\CommandInterface;

final class SplitThreadCommand implements CommandInterface
{
    public function __construct(
        public readonly int $sourceThreadId,
        public readonly string $newTitle,
        public readonly int $newCategoryId,
        public readonly array $postIds,
        public readonly int $actorUserId
    ) {
    }
}
