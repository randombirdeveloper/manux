<?php

declare(strict_types=1);

namespace App\Auth\Policies;

use App\Domain\Entities\Role;
use App\Domain\Entities\User;

class UserPolicy
{
    public function ban(User $admin, User $targetUser): bool
    {
        return ($admin->role_id === Role::ROLE_SUPER_ADMIN || $admin->role_id === Role::ROLE_ADMIN) && $admin->id !== $targetUser->id && $targetUser->role_id !== Role::ROLE_SUPER_ADMIN;
    }

    public function editProfile(User $actor, User $targetUser): bool
    {
        return $actor->id === $targetUser->id || $actor->role_id === Role::ROLE_SUPER_ADMIN || $actor->role_id === Role::ROLE_ADMIN;
    }

    public function viewProfile(User $actor, User $targetUser): bool
    {
        return true;
    }
}
