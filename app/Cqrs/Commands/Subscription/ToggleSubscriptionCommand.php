<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Subscription;

use App\Shared\Application\Bus\CommandInterface;

class ToggleSubscriptionCommand implements CommandInterface
{
    public function __construct(
        public int $userId,
        public int $threadId
    ) {
    }
}
