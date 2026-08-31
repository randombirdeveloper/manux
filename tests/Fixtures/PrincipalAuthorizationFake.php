<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Application\Contracts\PrincipalAuthorizationInterface;

final class PrincipalAuthorizationFake implements PrincipalAuthorizationInterface
{
    public function __construct(
        private readonly array $roles = [],
        private readonly array $permissions = []
    ) {
    }

    public function allows(int $userId, string $permission): bool
    {
        return in_array($permission, $this->permissions[$userId] ?? [], true);
    }

    public function roleId(int $userId): ?int
    {
        $roleId = (int)($this->roles[$userId] ?? 0);
        return $roleId > 0 ? $roleId : null;
    }
}
