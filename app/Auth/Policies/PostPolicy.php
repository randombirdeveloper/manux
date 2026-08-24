<?php

declare(strict_types=1);

namespace App\Auth\Policies;

use App\Domain\Entities\Post;
use App\Domain\Entities\User;

class PostPolicy
{
    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id || $user->role_id === 1 || $user->role_id === 2;
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->id === $post->user_id || $user->role_id === 1 || $user->role_id === 2;
    }

    public function report(User $user, Post $post): bool
    {
        return $user->id !== $post->user_id;
    }
}

