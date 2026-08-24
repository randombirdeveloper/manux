<?php

declare(strict_types=1);

namespace App\Api\resources;

use App\Domain\Entities\User;

class UserResource
{
    public static function toArray(User $user): array
    {
        return [
            'id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'role_id' => $user->role_id,
            'avatar_url' => $user->avatar_url ?? null,
            'reputation' => $user->reputation ?? 0,
            'is_banned' => (bool)($user->is_banned ?? false),
            'created_at' => $user->created_at,
        ];
    }

    public static function collection(array $users): array
    {
        return array_map(fn(User $u) => self::toArray($u), $users);
    }
}

