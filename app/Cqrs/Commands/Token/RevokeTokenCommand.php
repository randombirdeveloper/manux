<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Token;

use App\Shared\Application\Bus\CommandInterface;

class RevokeTokenCommand implements CommandInterface
{
    public function __construct(
        public int $tokenId
    ) {}
}
