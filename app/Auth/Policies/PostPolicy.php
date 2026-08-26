<?php

declare(strict_types=1);

namespace App\Auth\Policies;

use App\Domain\Entities\Post;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;

class PostPolicy
{
    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id || $user->role_id === Role::ROLE_SUPER_ADMIN || $user->role_id === Role::ROLE_ADMIN;
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->id === $post->user_id || $user->role_id === Role::ROLE_SUPER_ADMIN || $user->role_id === Role::ROLE_ADMIN;
    }

    public function report(User $user, Post $post): bool
    {
        return $user->id !== $post->user_id;
    }
}
