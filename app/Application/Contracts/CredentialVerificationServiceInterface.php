<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Domain\Entities\User;

interface CredentialVerificationServiceInterface
{
    public function verifyPassword(User $user, string $plainPassword): bool;

    public function authenticate(string $identifier, string $plainPassword): ?User;
}
