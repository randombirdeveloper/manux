<?php

declare(strict_types=1);

namespace App\Auth\Policies;

use App\Auth\Contracts\PermissionCheckerInterface;
use App\Auth\RbacEngine;
use App\Domain\Entities\Category;
use App\Domain\Entities\User;

class CategoryPolicy
{
    private PermissionCheckerInterface $rbac;

    public function __construct(?PermissionCheckerInterface $rbac = null)
    {
        $this->rbac = $rbac ?? new RbacEngine();
    }

    public function create(User $user, Category $category): bool
    {
        return $this->rbac->roleHasPermission($user->role_id, \App\Domain\Enums\SystemCapability::CATEGORY_CREATE);
    }

    public function update(User $user, Category $category): bool
    {
        return $this->rbac->roleHasPermission($user->role_id, \App\Domain\Enums\SystemCapability::CATEGORY_EDIT);
    }

    public function delete(User $user, Category $category): bool
    {
        return $this->rbac->roleHasPermission($user->role_id, \App\Domain\Enums\SystemCapability::CATEGORY_DELETE);
    }
}
