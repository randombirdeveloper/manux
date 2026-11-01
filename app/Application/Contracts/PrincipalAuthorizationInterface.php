<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use Framework\Contracts\Security\PermissionKeyInterface;
use App\Domain\Enums\SystemCapability;

interface PrincipalAuthorizationInterface
{
    public function allows(int $userId, PermissionKeyInterface|SystemCapability|string $permission, ?int $tenantId = null): bool;

    public function hasCapability(int $userId, PermissionKeyInterface|SystemCapability|string $capability, ?int $tenantId = null): bool;

    public function roleHasCapability(int $roleId, PermissionKeyInterface|SystemCapability|string $capability): bool;

    public function roleId(int $userId, ?int $tenantId = null): ?int;

    public function roleCapabilities(int $roleId): array;

    public function userCapabilities(int $userId, ?int $tenantId = null): array;
}
