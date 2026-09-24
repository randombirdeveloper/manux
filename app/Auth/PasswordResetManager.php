<?php

declare(strict_types=1);

namespace App\Auth;

use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\PasswordResetRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;

class PasswordResetManager
{
    public function __construct(
        private readonly PasswordResetRepositoryInterface $passwordResets,
        private readonly UserRepositoryInterface $users
    ) {
    }

    public function createResetToken(string $email): ?string
    {
        $user = $this->users->findByEmail($email);
        if (!$user instanceof User) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $this->passwordResets->createToken($email, hash('sha256', $token), 3600);

        return $token;
    }

    public function resetPassword(string $token, string $newPassword): bool
    {
        $tokenHash = hash('sha256', $token);
        $reset = $this->passwordResets->findByToken($tokenHash);
        if ($reset === null) {
            return false;
        }

        $createdAt = strtotime((string)($reset['created_at'] ?? ''));
        if ($createdAt === false || time() - $createdAt > 3600) {
            return false;
        }

        $this->passwordResets->deleteByEmail((string)$reset['email']);

        $user = $this->users->findByEmail((string)$reset['email']);
        if (!$user instanceof User) {
            return false;
        }

        $user->password_hash = password_hash($newPassword, PASSWORD_ARGON2ID);
        $this->users->save($user);

        return true;
    }
}
