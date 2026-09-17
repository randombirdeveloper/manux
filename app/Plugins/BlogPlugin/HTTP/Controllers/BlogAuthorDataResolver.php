<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\HTTP\Controllers;

class BlogAuthorDataResolver
{
    public function fetchUserData(int $userId): ?array
    {
        $users = function_exists('app') && app()->has(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class)
            ? app(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class)
            : null;

        if ($users !== null) {
            $user = $users->find($userId);
            if ($user !== null) {
                return [
                    'id' => $user->id,
                    'username' => $user->username,
                    'email' => $user->email,
                    'avatar' => $user->avatar,
                    'role_id' => $user->role_id,
                ];
            }
        }

        return null;
    }
}
