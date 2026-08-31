<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Vote;

class CastVoteCommand
{
    public function __construct(
        public int $userId,
        public string $votableType,
        public int $votableId,
        public int $value
    ) {}
}
