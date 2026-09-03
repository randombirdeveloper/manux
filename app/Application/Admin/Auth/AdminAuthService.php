<?php

declare(strict_types=1);

namespace App\Application\Admin\Auth;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Domain\Entities\User;

final class AdminAuthService
{
    public function __construct(
        private readonly EntityStoreInterface $entities,
        private readonly PrincipalAuthorizationInterface $authorization
    ) {}

    public function authenticate(string $usernameOrEmail, string $password): ?User
    {
        $user = $this->entities->findOneBy(User::class, ['email' => $usernameOrEmail])
            ?? $this->entities->findOneBy(User::class, ['username' => $usernameOrEmail]);

        if ($user instanceof User && password_verify($password, (string)$user->password_hash)) {
            if ($this->authorization->allows((int)$user->id, 'system.admin_access')) {
                return $user;
            }
        }

        return null;
    }

    public function isAuthorized(int $userId): bool
    {
        return $this->authorization->allows($userId, 'system.admin_access');
    }
}
