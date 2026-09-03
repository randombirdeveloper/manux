<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

final class LoginUserCommand
{
    public function __construct(
        public string $email,
        public string $password
    ) {
    }
}
