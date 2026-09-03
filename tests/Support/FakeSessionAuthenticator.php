<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Contracts\SessionAuthenticatorInterface;
use App\Domain\Entities\User;

final class FakeSessionAuthenticator implements SessionAuthenticatorInterface
{
    private ?User $authenticatedUser = null;

    public function authenticate(User $user): void
    {
        $this->authenticatedUser = $user;
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['user_id'] = (int)($user->id ?? 1);
        $_SESSION['username'] = (string)($user->username ?? 'testuser');
        $_SESSION['role_id'] = (int)($user->role_id ?? 1);
    }

    public function clear(): void
    {
        $this->authenticatedUser = null;
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role_id']);
    }

    public function user(): ?User
    {
        return $this->authenticatedUser;
    }

    public function isAuthenticated(): bool
    {
        return $this->authenticatedUser !== null;
    }
}
