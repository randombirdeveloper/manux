<?php

declare(strict_types=1);

namespace App\Auth\Policies;

use App\Domain\Entities\Category;
use App\Domain\Entities\User;

class CategoryPolicy
{
    public function create(User $user, Category $category): bool
    {
        return $user->role_id === 1;
    }

    public function update(User $user, Category $category): bool
    {
        return $user->role_id === 1;
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->role_id === 1;
    }
}

