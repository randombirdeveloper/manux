<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Shared\Application\Bus\CommandInterface;

class RateThreadCommand implements CommandInterface
{
    public function __construct(
        public int $threadId,
        public int $userId,
        public int $rating,
        public string $tenantId = 'default'
    ) {
    }
}
