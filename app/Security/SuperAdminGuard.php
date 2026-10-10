<?php

declare(strict_types=1);

namespace App\Security;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Domain\Enums\SystemCapability;

class SuperAdminGuard
{
    public static function isSuperAdmin(int|string $userId, int|string|null $roleId = null): bool
    {
        $id = (int)$userId;
        if ($id <= 0) {
            return false;
        }

        if ($id === 1 || (string)$userId === '1') {
            return true;
        }

        if ($roleId !== null && (int)$roleId === \App\Domain\Entities\Role::ROLE_SUPER_ADMIN) {
            return true;
        }

        if ($roleId !== null && (int)$roleId > 0) {
            $rbac = new \App\Auth\RbacEngine();
            if ($rbac->roleHasPermission((int)$roleId, SystemCapability::ROOT)) {
                return true;
            }
        }

        if (function_exists('app') && app()->has(PrincipalAuthorizationInterface::class)) {
            $auth = app(PrincipalAuthorizationInterface::class);
            if ($auth->hasCapability($id, SystemCapability::ROOT)) {
                return true;
            }
        }

        $em = function_exists('app') && app()->has(\App\Database\EntityManager::class)
            ? app(\App\Database\EntityManager::class)
            : new \App\Database\EntityManager();
        $user = $em->find(\App\Domain\Entities\User::class, $id);
        if ($user instanceof \App\Domain\Entities\User && (int)$user->role_id > 0) {
            $effectiveRoleId = (int)$user->role_id;
            $rbac = new \App\Auth\RbacEngine();
            return $rbac->roleHasPermission($effectiveRoleId, SystemCapability::ROOT);
        }

        return false;
    }
}
