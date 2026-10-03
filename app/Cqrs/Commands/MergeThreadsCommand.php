<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Shared\Application\Bus\CommandInterface;

final class MergeThreadsCommand implements CommandInterface
{
    public function __construct(
        public readonly int $sourceThreadId,
        public readonly int $targetThreadId,
        public readonly int $actorUserId,
        public readonly ?string $reason = null
    ) {
    }
}
