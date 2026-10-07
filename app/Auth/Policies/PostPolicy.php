<?php

declare(strict_types=1);

namespace App\Auth\Policies;

use App\Auth\Contracts\PermissionCheckerInterface;
use App\Auth\RbacEngine;
use App\Domain\Entities\Post;
use App\Domain\Entities\User;

class PostPolicy
{
    private PermissionCheckerInterface $rbac;

    public function __construct(?PermissionCheckerInterface $rbac = null)
    {
        $this->rbac = $rbac ?? new RbacEngine();
    }

    public function update(User $user, Post $post): bool
    {
        $permission = $user->id === $post->user_id
            ? \App\Domain\Enums\SystemCapability::POST_EDIT
            : \App\Domain\Enums\SystemCapability::POST_EDIT_ANY;
        return $this->rbac->roleHasPermission($user->role_id, $permission);
    }

    public function delete(User $user, Post $post): bool
    {
        $permission = $user->id === $post->user_id
            ? \App\Domain\Enums\SystemCapability::POST_DELETE
            : \App\Domain\Enums\SystemCapability::POST_DELETE_ANY;
        return $this->rbac->roleHasPermission($user->role_id, $permission);
    }

    public function report(User $user, Post $post): bool
    {
        return $user->id !== $post->user_id;
    }
}
