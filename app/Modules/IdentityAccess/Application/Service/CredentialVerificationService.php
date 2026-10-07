<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Application\Service;

use App\Application\Contracts\CredentialVerificationServiceInterface;
use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\LegacyPasswordRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Modules\Migration\Domain\Contract\LegacyPasswordSchemeVerifierInterface;
use App\Modules\Migration\Infrastructure\Security\MyBbPasswordVerifier;
use App\Modules\Migration\Infrastructure\Security\VBulletin34PasswordVerifier;
use App\Modules\Migration\Infrastructure\Security\VBulletin56PasswordVerifier;
use App\Modules\Migration\Infrastructure\Security\XenForoPasswordVerifier;

final class CredentialVerificationService implements CredentialVerificationServiceInterface
{
    private array $verifiers;

    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly LegacyPasswordRepositoryInterface $legacyPasswords,
        array $verifiers = []
    ) {
        $this->verifiers = !empty($verifiers) ? $verifiers : [
            new MyBbPasswordVerifier(),
            new XenForoPasswordVerifier(),
            new VBulletin34PasswordVerifier(),
            new VBulletin56PasswordVerifier(),
        ];
    }

    public function verifyPassword(User $user, string $plainPassword): bool
    {
        if ($plainPassword === '') {
            return false;
        }

        if (password_verify($plainPassword, (string)$user->password_hash)) {
            $this->handleSuccessfulArgonRehash($user, $plainPassword);
            return true;
        }

        $legacy = $this->legacyPasswords->findByUserId((int)$user->id);
        if ($legacy === null) {
            return false;
        }

        $extra = !empty($legacy->extra) ? (json_decode($legacy->extra, true) ?? []) : [];
        foreach ($this->verifiers as $verifier) {
            if ($verifier instanceof LegacyPasswordSchemeVerifierInterface && $verifier->supports($legacy->scheme)) {
                if ($verifier->verify($plainPassword, $legacy->hash, $legacy->salt, is_array($extra) ? $extra : [])) {
                    $user->password_hash = password_hash($plainPassword, PASSWORD_ARGON2ID);
                    $user->updated_at = date('Y-m-d H:i:s');
                    $this->users->save($user);
                    $this->legacyPasswords->deleteByUserId((int)$user->id);
                    return true;
                }
            }
        }

        return false;
    }

    public function authenticate(string $identifier, string $plainPassword): ?User
    {
        $identifier = trim($identifier);
        $plainPassword = trim($plainPassword);

        if ($identifier === '' || $plainPassword === '') {
            return null;
        }

        $user = null;
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false) {
            $user = $this->users->findByEmail(mb_strtolower($identifier, 'UTF-8'));
        }

        if (!$user instanceof User) {
            $user = $this->users->findByUsername($identifier);
        }

        if (!$user instanceof User) {
            return null;
        }

        if ($this->verifyPassword($user, $plainPassword)) {
            return $user;
        }

        return null;
    }

    private function handleSuccessfulArgonRehash(User $user, string $plainPassword): void
    {
        if (password_needs_rehash((string)$user->password_hash, PASSWORD_ARGON2ID)) {
            $user->password_hash = password_hash($plainPassword, PASSWORD_ARGON2ID);
            $user->updated_at = date('Y-m-d H:i:s');
            $this->users->save($user);
        }

        $this->legacyPasswords->deleteByUserId((int)$user->id);
    }
}
