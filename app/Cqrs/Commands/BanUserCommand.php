<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Shared\Application\Bus\CommandInterface;

class BanUserCommand implements CommandInterface
{
    public function __construct(
        public int $user_id,
        public string $reason
    ) {
    }
}
