<?php

declare(strict_types=1);

namespace App\Auth\Policies;

use App\Auth\Contracts\PermissionCheckerInterface;
use App\Auth\RbacEngine;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;

class ThreadPolicy
{
    private PermissionCheckerInterface $rbac;

    public function __construct(?PermissionCheckerInterface $rbac = null)
    {
        $this->rbac = $rbac ?? new RbacEngine();
    }

    public function update(User $user, Thread $thread): bool
    {
        $permission = $user->id === $thread->user_id
            ? \App\Domain\Enums\SystemCapability::THREAD_EDIT
            : \App\Domain\Enums\SystemCapability::THREAD_EDIT_ANY;
        return $this->rbac->roleHasPermission($user->role_id, $permission);
    }

    public function delete(User $user, Thread $thread): bool
    {
        $permission = $user->id === $thread->user_id
            ? \App\Domain\Enums\SystemCapability::THREAD_DELETE
            : \App\Domain\Enums\SystemCapability::THREAD_DELETE_ANY;
        return $this->rbac->roleHasPermission($user->role_id, $permission);
    }

    public function lock(User $user, Thread $thread): bool
    {
        return $this->rbac->roleHasPermission($user->role_id, \App\Domain\Enums\SystemCapability::THREAD_LOCK);
    }
}
