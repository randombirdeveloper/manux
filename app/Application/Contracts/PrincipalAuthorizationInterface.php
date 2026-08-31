<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface PrincipalAuthorizationInterface
{
    public function allows(int $userId, string $permission): bool;

    public function roleId(int $userId): ?int;
}
