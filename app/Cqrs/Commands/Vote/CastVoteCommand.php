<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Vote;

use App\Shared\Application\Bus\CommandInterface;

class CastVoteCommand implements CommandInterface
{
    public function __construct(
        public int $userId,
        public string $votableType,
        public int $votableId,
        public int $value
    ) {
    }
}
