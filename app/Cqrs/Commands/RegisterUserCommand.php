<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Shared\Application\Bus\CommandInterface;

final class RegisterUserCommand implements CommandInterface
{
    public function __construct(
        public string $username,
        public string $email,
        public string $password
    ) {
    }
}
