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

        $_SESSION['user_id'] = $user->id;
        $_SESSION['username'] = $user->username;
        $_SESSION['role'] = 'member';
    }

    public function clear(): void
    {
        $this->startSession();

        unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role']);
    }

    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
}
