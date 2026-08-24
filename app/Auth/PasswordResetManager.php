<?php

declare(strict_types=1);

namespace App\Auth;

use App\Database\EntityManager;
use App\Domain\Entities\User;

class PasswordResetManager
{
    private array $memoryTokens = [];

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
        $now = date('Y-m-d H:i:s');

        try {
            $pdo = $this->em->getConnection()->getPdo();
            $stmt = $pdo->prepare("DELETE FROM password_resets WHERE email = :email");
            $stmt->execute(['email' => $email]);

            $insertStmt = $pdo->prepare("INSERT INTO password_resets (email, token, created_at) VALUES (:email, :token, :created_at)");
            $insertStmt->execute([
                'email' => $email,
                'token' => $token,
                'created_at' => $now,
            ]);
        } catch (\Throwable) {
            $this->memoryTokens[$token] = [
                'user_id' => $user->id,
                'email' => $email,
                'expires_at' => time() + 3600,
            ];
        }

        return $token;
    }

    public function resetPassword(string $token, string $newPassword): bool
    {
        $email = null;

        try {
            $pdo = $this->em->getConnection()->getPdo();
            $stmt = $pdo->prepare("SELECT email, created_at FROM password_resets WHERE token = :token");
            $stmt->execute(['token' => $token]);
            $row = $stmt->fetch();

            if ($row && !empty($row['email'])) {
                $createdAt = strtotime((string)$row['created_at']);
                if (time() - $createdAt <= 3600) {
                    $email = (string)$row['email'];
                }
                $delStmt = $pdo->prepare("DELETE FROM password_resets WHERE token = :token");
                $delStmt->execute(['token' => $token]);
            }
        } catch (\Throwable) {
        }

        if ($email === null && isset($this->memoryTokens[$token])) {
            $data = $this->memoryTokens[$token];
            if (time() <= $data['expires_at']) {
                $email = $data['email'];
            }
            unset($this->memoryTokens[$token]);
        }

        if ($email === null) {
            return false;
        }

        /** @var User|null $user */
        $user = $this->em->findOneBy(User::class, ['email' => $email]);
        if (!$user) {
            return false;
        }

        $user->password_hash = password_hash($newPassword, PASSWORD_ARGON2ID);
        $this->em->save($user);

        return true;
    }
}
