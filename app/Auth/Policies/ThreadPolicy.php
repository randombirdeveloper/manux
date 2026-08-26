<?php

declare(strict_types=1);

namespace App\Auth\Policies;

use App\Domain\Entities\Role;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;

class ThreadPolicy
{
    public function update(User $user, Thread $thread): bool
    {
        return $user->id === $thread->user_id || $user->role_id === Role::ROLE_SUPER_ADMIN || $user->role_id === Role::ROLE_ADMIN || $user->role_id === Role::ROLE_MODERATOR;
    }

    public function delete(User $user, Thread $thread): bool
    {
        return $user->role_id === Role::ROLE_SUPER_ADMIN || $user->role_id === Role::ROLE_ADMIN || $user->role_id === Role::ROLE_MODERATOR;
    }

    public function lock(User $user, Thread $thread): bool
    {
        return $user->role_id === Role::ROLE_SUPER_ADMIN || $user->role_id === Role::ROLE_ADMIN || $user->role_id === Role::ROLE_MODERATOR;
    }
}
