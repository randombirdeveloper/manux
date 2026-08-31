<?php

declare(strict_types=1);

namespace App\Auth;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\PasswordReset;
use App\Domain\Entities\User;

class PasswordResetManager
{
    private EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
    }

    public function createResetToken(string $email): ?string
    {
        $user = $this->em->findOneBy(User::class, ['email' => $email]);
        if (!$user instanceof User) {
            return null;
        }

        foreach ($this->em->findBy(PasswordReset::class, ['email' => $email]) as $existingReset) {
            $this->em->remove($existingReset);
        }

        $token = bin2hex(random_bytes(32));
        $reset = new PasswordReset();
        $reset->email = $email;
        $reset->token = hash('sha256', $token);
        $this->em->persist($reset);
        $this->em->flush();

        return $token;
    }

    public function resetPassword(string $token, string $newPassword): bool
    {
        $reset = $this->em->findOneBy(PasswordReset::class, ['token' => hash('sha256', $token)]);
        if (!$reset instanceof PasswordReset) {
            return false;
        }

        $this->em->remove($reset);
        $this->em->flush();

        $createdAt = strtotime($reset->created_at);
        if ($createdAt === false || time() - $createdAt > 3600) {
            return false;
        }

        $user = $this->em->findOneBy(User::class, ['email' => $reset->email]);
        if (!$user instanceof User) {
            return false;
        }

        $user->password_hash = password_hash($newPassword, PASSWORD_ARGON2ID);
        $this->em->save($user);

        return true;
    }
}
