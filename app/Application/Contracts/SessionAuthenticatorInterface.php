<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Domain\Entities\User;

interface SessionAuthenticatorInterface
{
    public function authenticate(User $user): void;

    public function clear(): void;
}
