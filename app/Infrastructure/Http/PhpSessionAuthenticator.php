<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\Contracts\SessionAuthenticatorInterface;
use App\Domain\Entities\User;

final class PhpSessionAuthenticator implements SessionAuthenticatorInterface
{
    public function authenticate(User $user): void
    {
        $this->startSession();
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_regenerate_id(true);
        }

        $_SESSION['user_id'] = $user->id;
        $_SESSION['username'] = $user->username;
        $_SESSION['role'] = 'member';
        $_SESSION['avatar'] = (string)($user->avatar ?? '');
    }

    public function clear(): void
    {
        $this->startSession();

        unset(
            $_SESSION['user_id'],
            $_SESSION['user'],
            $_SESSION['user_name'],
            $_SESSION['username'],
            $_SESSION['role'],
            $_SESSION['role_id'],
            $_SESSION['is_admin'],
            $_SESSION['admin_user_id'],
            $_SESSION['admin_logged_in'],
            $_SESSION['demo_user'],
            $_SESSION['avatar']
        );
    }

    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
}
