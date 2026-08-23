<?php

declare(strict_types=1);

namespace App\Auth;

use App\Database\EntityManager;

class RbacEngine
{
    private EntityManager $em;
    private array $permissionCache = [];

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? new EntityManager();
    }

    public function userHasPermission(int $roleId, string $permissionSlug): bool
    {
        if ($roleId === 1) { // Admin role always has all permissions
            return true;
        }

        $cacheKey = "{$roleId}_{$permissionSlug}";
        if (isset($this->permissionCache[$cacheKey])) {
            return $this->permissionCache[$cacheKey];
        }

        /** @var \App\Domain\Entities\Permission|null $perm */
        $perm = $this->em->findOneBy(\App\Domain\Entities\Permission::class, ['slug' => $permissionSlug]);
        if ($perm === null || $perm->id === null) {
            $this->permissionCache[$cacheKey] = false;
            return false;
        }

        /** @var \App\Domain\Entities\RolePermission|null $rolePerm */
        $rolePerm = $this->em->findOneBy(\App\Domain\Entities\RolePermission::class, [
            'role_id' => $roleId,
            'permission_id' => $perm->id,
        ]);

        $hasPerm = ($rolePerm !== null);

        $this->permissionCache[$cacheKey] = $hasPerm;
        return $hasPerm;
    }
}
