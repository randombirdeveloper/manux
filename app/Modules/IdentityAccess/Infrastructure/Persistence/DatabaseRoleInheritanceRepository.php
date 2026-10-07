<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\RoleInheritance;
use App\Modules\IdentityAccess\Domain\Repository\RoleInheritanceRepositoryInterface;

class DatabaseRoleInheritanceRepository implements RoleInheritanceRepositoryInterface
{
    private ?EntityStoreInterface $entityStore;

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        $this->entityStore = $entityStore ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
    }

    public function findChildRoleIds(int $parentRoleId): array
    {
        if ($this->entityStore === null) {
            return [];
        }
        $records = $this->entityStore->findBy(RoleInheritance::class, ['parent_role_id' => $parentRoleId]);
        return array_map(static fn (RoleInheritance $ri): int => (int)$ri->child_role_id, $records);
    }

    public function findParentRoleIds(int $childRoleId): array
    {
        if ($this->entityStore === null) {
            return [];
        }
        $records = $this->entityStore->findBy(RoleInheritance::class, ['child_role_id' => $childRoleId]);
        return array_map(static fn (RoleInheritance $ri): int => (int)$ri->parent_role_id, $records);
    }

    public function save(RoleInheritance $inheritance): void
    {
        $this->entityStore?->save($inheritance);
    }

    public function deleteByParentRole(int $parentRoleId): void
    {
        $this->entityStore?->deleteWhere(RoleInheritance::class, ['parent_role_id' => $parentRoleId]);
    }

    public function deleteByRole(int $roleId): void
    {
        $this->entityStore?->deleteWhere(RoleInheritance::class, ['parent_role_id' => $roleId]);
        $this->entityStore?->deleteWhere(RoleInheritance::class, ['child_role_id' => $roleId]);
    }
}
