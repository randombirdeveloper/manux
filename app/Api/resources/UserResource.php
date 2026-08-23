<?php

declare(strict_types=1);

namespace App\Api\resources;

use App\Domain\Entities\User;

class UserResource
{
    public static function toArray(User $user): array
    {
        return [
            'type' => 'users',
            'id' => (string)$user->id,
            'attributes' => [
                'username' => $user->username,
                'email' => $user->email,
                'role_id' => $user->role_id,
                'is_active' => $user->is_active,
                'created_at' => $user->created_at,
            ],
        ];
    }

    public static function collection(array $users): array
    {
        return array_map([self::class, 'toArray'], $users);
    }
}
