<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Domain\Repository;

use App\Domain\Entities\RoleInheritance;

interface RoleInheritanceRepositoryInterface
{
    public function findChildRoleIds(int $parentRoleId): array;

    public function findParentRoleIds(int $childRoleId): array;

    public function save(RoleInheritance $inheritance): void;

    public function deleteByParentRole(int $parentRoleId): void;

    public function deleteByRole(int $roleId): void;
}
