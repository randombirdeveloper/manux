<?php

declare(strict_types=1);

namespace App\Application\Admin\Auth;

use App\Application\Contracts\CredentialVerificationServiceInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;

final class AdminAuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly PrincipalAuthorizationInterface $authorization,
        private readonly ?CredentialVerificationServiceInterface $credentialVerifier = null
    ) {
    }

    public function authenticate(string $usernameOrEmail, string $password): ?User
    {
        $user = $this->users->findByEmail($usernameOrEmail)
            ?? $this->users->findByUsername($usernameOrEmail);

        if (!$user instanceof User || $user->isBanned() || $user->isSuspended()) {
            return null;
        }

        $verifier = $this->credentialVerifier ?? (function_exists('app') && app()->has(CredentialVerificationServiceInterface::class) ? app(CredentialVerificationServiceInterface::class) : null);
        $isValid = $verifier instanceof CredentialVerificationServiceInterface
            ? $verifier->verifyPassword($user, $password)
            : password_verify($password, (string)$user->password_hash);

        if ($isValid && $this->authorization->allows((int)$user->id, \App\Domain\Enums\SystemCapability::ADMIN_ACCESS)) {
            return $user;
        }

        return null;
    }

    public function isAuthorized(int $userId): bool
    {
        return $this->authorization->allows($userId, \App\Domain\Enums\SystemCapability::ADMIN_ACCESS);
    }
}
