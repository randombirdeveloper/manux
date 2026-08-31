<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Token;

class RevokeTokenCommand
{
    public function __construct(
        public int $tokenId
    ) {}
}
