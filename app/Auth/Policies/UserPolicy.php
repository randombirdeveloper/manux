<?php

declare(strict_types=1);

namespace App\Auth\Policies;

use App\Auth\Contracts\PermissionCheckerInterface;
use App\Auth\RbacEngine;
use App\Domain\Entities\User;

class UserPolicy
{
    private PermissionCheckerInterface $rbac;

    public function __construct(?PermissionCheckerInterface $rbac = null)
    {
        $this->rbac = $rbac ?? new RbacEngine();
    }

    public function ban(User $admin, User $targetUser): bool
    {
        return $this->rbac->roleHasPermission($admin->role_id, \App\Domain\Enums\SystemCapability::MEMBER_DELETE)
            && $admin->id !== $targetUser->id
            && !$this->rbac->roleHasPermission($targetUser->role_id, \App\Domain\Enums\SystemCapability::ADMIN_ACCESS);
    }

    public function editProfile(User $actor, User $targetUser): bool
    {
        return $actor->id === $targetUser->id || $this->rbac->roleHasPermission($actor->role_id, \App\Domain\Enums\SystemCapability::MEMBER_EDIT);
    }

    public function viewProfile(User $actor, User $targetUser): bool
    {
        return true;
    }
}
