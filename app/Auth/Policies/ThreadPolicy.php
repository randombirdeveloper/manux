<?php

declare(strict_types=1);

namespace App\Auth\Policies;

use App\Domain\Entities\Thread;
use App\Domain\Entities\User;

class ThreadPolicy
{
    public function update(User $user, Thread $thread): bool
    {
        // Owner or Admin/Moderator can update thread
        return $user->id === $thread->user_id || $user->role_id === 1 || $user->role_id === 3;
    }

    public function delete(User $user, Thread $thread): bool
    {
        return $user->role_id === 1 || $user->role_id === 3;
    }

    public function lock(User $user, Thread $thread): bool
    {
        return $user->role_id === 1 || $user->role_id === 3;
    }
}
