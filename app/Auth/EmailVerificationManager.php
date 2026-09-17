<?php

declare(strict_types=1);

namespace App\Auth;

use App\Database\Repositories\DatabaseEmailVerificationTokenRepository;
use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\EmailVerificationTokenRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;

class EmailVerificationManager
{
    private UserRepositoryInterface $users;
    private EmailVerificationTokenRepositoryInterface $tokens;

    public function __construct(
        ?UserRepositoryInterface $users = null,
        ?EmailVerificationTokenRepositoryInterface $tokens = null
    ) {
        $this->users = $users ?? (function_exists('app') && app()->has(UserRepositoryInterface::class) ? app(UserRepositoryInterface::class) : new \App\Infrastructure\Persistence\EntityManagerUserRepository());
        $this->tokens = $tokens ?? (function_exists('app') && app()->has(EmailVerificationTokenRepositoryInterface::class) ? app(EmailVerificationTokenRepositoryInterface::class) : new DatabaseEmailVerificationTokenRepository());
    }

    public function generateVerificationToken(User $user): string
    {
        $token = bin2hex(random_bytes(16));
        $tokenHash = hash('sha256', $token);

        $this->tokens->createToken((int)$user->id, $tokenHash, 86400);

        return $token;
    }

    public function verifyEmail(string $token): bool
    {
        $tokenHash = hash('sha256', $token);
        $record = $this->tokens->findByTokenHash($tokenHash);

        if ($record === null) {
            return false;
        }

        if (!empty($record['used_at'])) {
            return false;
        }

        $expiresAt = strtotime((string)($record['expires_at'] ?? ''));
        if ($expiresAt === false || time() > $expiresAt) {
            return false;
        }

        $user = $this->users->find((int)$record['user_id']);
        if (!$user instanceof User) {
            return false;
        }

        $this->tokens->markAsUsed((int)$record['id']);

        $now = date('Y-m-d H:i:s');
        $user->is_active = true;
        $user->email_verified_at = $now;
        $user->email_verification_required = 0;
        $user->updated_at = $now;
        $this->users->save($user);

        return true;
    }
}
