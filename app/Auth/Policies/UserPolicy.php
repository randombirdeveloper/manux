<?php

declare(strict_types=1);

namespace App\Auth\Policies;

use App\Domain\Entities\User;

class UserPolicy
{
    public function ban(User $admin, User $targetUser): bool
    {
        return ($admin->role_id === 1 || $admin->role_id === 2) && $admin->id !== $targetUser->id && $targetUser->role_id !== 1;
    }

    public function editProfile(User $actor, User $targetUser): bool
    {
        return $actor->id === $targetUser->id || $actor->role_id === 1;
    }

    public function viewProfile(User $actor, User $targetUser): bool
    {
        return true;
    }
}

