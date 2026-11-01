<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Application\Contracts\CredentialVerificationServiceInterface;
use App\Domain\Entities\PendingEmailChange;
use App\Domain\Entities\User;
use App\Domain\Repositories\PendingEmailChangeRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;

final class EmailChangeValidator
{
    public function __construct(
        private readonly ?CredentialVerificationServiceInterface $credentialVerifier = null
    ) {
    }

    public function validateRequest(
        User $user,
        string $newEmail,
        string $currentPassword,
        ?UserRepositoryInterface $userRepo,
        EmailChangeNotifier $notifier,
        string $locale
    ): ?string {
        if ($newEmail === '' || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            return $notifier->trans('validation.email_invalid', [], $locale);
        }

        if (strtolower(trim($user->email)) === $newEmail) {
            return $notifier->trans('members.email_same_as_current', [], $locale);
        }

        $verifier = $this->credentialVerifier ?? (function_exists('app') && app()->has(CredentialVerificationServiceInterface::class) ? app(CredentialVerificationServiceInterface::class) : null);
        $isPasswordValid = $currentPassword !== '' && ($verifier instanceof CredentialVerificationServiceInterface
            ? $verifier->verifyPassword($user, $currentPassword)
            : password_verify($currentPassword, $user->password_hash));

        if (!$isPasswordValid) {
            return $notifier->trans('members.invalid_current_password', [], $locale);
        }

        $existingUser = $userRepo?->findByEmail($newEmail);
        if ($existingUser instanceof User && (int)$existingUser->id !== (int)$user->id) {
            return $notifier->trans('validation.email_taken', [], $locale);
        }

        return null;
    }

    public function verifyTokenForView(
        string $token,
        ?PendingEmailChangeRepositoryInterface $pendingRepo,
        ?UserRepositoryInterface $userRepo
    ): array {
        if (trim($token) === '') {
            return ['status' => 'invalid', 'pending' => null, 'user' => null];
        }

        $tokenHash = hash('sha256', $token);
        $pending = $pendingRepo?->findByTokenHash($tokenHash);

        if (!$pending instanceof PendingEmailChange || !$pending->isValid()) {
            return ['status' => 'expired_or_invalid', 'pending' => null, 'user' => null];
        }

        $user = $userRepo?->find($pending->user_id);
        if (!$user instanceof User) {
            return ['status' => 'invalid', 'pending' => null, 'user' => null];
        }

        return ['status' => 'valid', 'pending' => $pending, 'user' => $user];
    }
}
