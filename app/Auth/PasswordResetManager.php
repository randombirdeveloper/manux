<?php

declare(strict_types=1);

namespace App\Auth;

use App\Database\EntityManager;
use App\Domain\Entities\User;

class PasswordResetManager
{
    private array $tokens = [];

    public function __construct(
        private ?EntityManager $em = null
    ) {
        $this->em = $em ?? new EntityManager();
    }

    public function createResetToken(string $email): ?string
    {
        /** @var User|null $user */
        $user = $this->em->findOneBy(User::class, ['email' => $email]);
        if (!$user) {
            return null;
        }

        $token = bin2hex(random_bytes(16));
        $this->tokens[$token] = [
            'user_id' => $user->id,
            'email' => $email,
            'expires_at' => time() + 3600, // 1 hour TTL
        ];

        return $token;
    }

    public function resetPassword(string $token, string $newPassword): bool
    {
        if (!isset($this->tokens[$token])) {
            return false;
        }

        $data = $this->tokens[$token];
        if (time() > $data['expires_at']) {
            unset($this->tokens[$token]);
            return false;
        }

        /** @var User|null $user */
        $user = $this->em->find(User::class, $data['user_id']);
        if (!$user) {
            return false;
        }

        $user->password_hash = password_hash($newPassword, PASSWORD_ARGON2ID);
        $this->em->save($user);

        unset($this->tokens[$token]);
        return true;
    }
}
