<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Token;

use App\Shared\Application\Bus\CommandInterface;

class CreateTokenCommand implements CommandInterface
{
    public function __construct(
        public int $userId,
        public string $name,
        public array $abilities = ['*']
    ) {
    }
}
