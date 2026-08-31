<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Subscription;

class ToggleSubscriptionCommand
{
    public function __construct(
        public int $userId,
        public int $threadId
    ) {}
}
