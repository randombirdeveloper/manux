<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Token;

class CreateTokenCommand
{
    public function __construct(
        public int $userId,
        public string $name,
        public array $abilities = ['*']
    ) {}
}
