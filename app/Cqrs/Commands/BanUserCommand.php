<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

class BanUserCommand
{
    public function __construct(
        public int $user_id,
        public string $reason
    ) {}
}

