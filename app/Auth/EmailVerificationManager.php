<?php

declare(strict_types=1);

namespace App\Auth;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\User;

class EmailVerificationManager
{
    private array $verificationTokens = [];
    private EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
    }

    public function generateVerificationToken(User $user): string
    {
        $token = bin2hex(random_bytes(16));
        $this->verificationTokens[$token] = [
            'user_id' => $user->id,
            'expires_at' => time() + 86400,
        ];
        return $token;
    }

    public function verifyEmail(string $token): bool
    {
        if (!isset($this->verificationTokens[$token])) {
            return false;
        }

        $data = $this->verificationTokens[$token];
        if (time() > $data['expires_at']) {
            unset($this->verificationTokens[$token]);
            return false;
        }

        $user = $this->em->find(User::class, $data['user_id']);
        if (!$user instanceof User) {
            return false;
        }

        $user->is_active = true;
        $this->em->save($user);

        unset($this->verificationTokens[$token]);
        return true;
    }
}

