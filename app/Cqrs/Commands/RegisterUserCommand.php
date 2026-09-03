<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

final class RegisterUserCommand
{
    public function __construct(
        public string $username,
        public string $email,
        public string $password
    ) {
    }
}
