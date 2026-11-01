<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Modules\IdentityAccess\Domain\Repository\OAuthIdentityRepositoryInterface;
use App\Application\Contracts\TransactionPortInterface;
use App\Domain\Entities\OAuthIdentity;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Exceptions\OAuthAuthenticationException;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;

final class OAuthAccountLinker
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly RoleRepositoryInterface $roles,
        private readonly OAuthIdentityRepositoryInterface $identities,
        private readonly ?TransactionPortInterface $transactionManager = null
    ) {
    }

    public function authenticate(string $provider, array $profile, ?int $currentUserId = null): User
    {
        $normalizedProvider = strtolower(trim($provider));
        $providerUserId = trim((string)($profile['id'] ?? ''));
        $email = strtolower(trim((string)($profile['email'] ?? '')));
        if (preg_match('/^[a-z0-9_-]+$/', $normalizedProvider) !== 1 || $providerUserId === '') {
            throw new OAuthAuthenticationException(__('errors.oauth_failed'));
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || ($profile['email_verified'] ?? false) !== true) {
            throw new OAuthAuthenticationException(__('errors.oauth_verified_email_required'));
        }

        $action = function () use ($normalizedProvider, $providerUserId, $email, $profile, $currentUserId): User {
            $identity = $this->identities->findByProviderIdentity($normalizedProvider, $providerUserId);
            if ($identity !== null) {
                if ($currentUserId !== null && $currentUserId > 0 && $identity->user_id !== $currentUserId) {
                    throw new OAuthAuthenticationException(__('errors.oauth_identity_conflict'));
                }
                $user = $this->users->find($identity->user_id);
                if (!$user instanceof User || !$user->isActive() || $user->isBanned() || $user->deleted_at !== null) {
                    throw new OAuthAuthenticationException(__('errors.oauth_failed'));
                }
                return $user;
            }

            $user = $this->resolveUser($email, (string)($profile['username'] ?? ''), $currentUserId);
            if (!$user->isActive() || $user->isBanned() || $user->deleted_at !== null) {
                throw new OAuthAuthenticationException(__('errors.oauth_failed'));
            }
            if ($this->identities->findByUserAndProvider((int)$user->id, $normalizedProvider) !== null) {
                throw new OAuthAuthenticationException(__('errors.oauth_identity_conflict'));
            }

            $identity = new OAuthIdentity();
            $identity->user_id = (int)$user->id;
            $identity->provider = $normalizedProvider;
            $identity->provider_user_id = $providerUserId;
            $identity->email = $email;
            $this->identities->save($identity);

            return $user;
        };

        if ($this->transactionManager !== null) {
            return $this->transactionManager->transactional($action);
        }

        return $action();
    }

    private function resolveUser(string $email, string $username, ?int $currentUserId): User
    {
        if ($currentUserId !== null && $currentUserId > 0) {
            $currentUser = $this->users->find($currentUserId);
            if (!$currentUser instanceof User) {
                throw new OAuthAuthenticationException(__('errors.unauthorized'));
            }
            return $currentUser;
        }

        $existing = $this->users->findByEmail($email);
        if ($existing instanceof User) {
            throw new OAuthAuthenticationException(__('errors.oauth_account_link_required'));
        }

        $role = $this->roles->findByCode('member')
            ?? $this->roles->findOneBy(['slug' => 'member']);
        if (!$role instanceof Role || $role->id === null) {
            throw new OAuthAuthenticationException(__('errors.oauth_failed'));
        }

        $user = new User();
        $user->username = $this->uniqueUsername($username);
        $user->email = $email;
        $user->password_hash = password_hash(bin2hex(random_bytes(32)), PASSWORD_ARGON2ID);
        $user->role_id = $role->id;
        $user->is_active = true;
        $this->users->save($user);
        return $user;
    }

    private function uniqueUsername(string $candidate): string
    {
        $normalized = trim((string)preg_replace('/[^\pL\pN_.-]+/u', '_', $candidate), '_.-');
        if ($normalized === '') {
            $normalized = 'user_' . bin2hex(random_bytes(4));
        }
        $normalized = mb_substr($normalized, 0, 40);

        if ($this->users->findByUsername($normalized) === null) {
            return $normalized;
        }
        return mb_substr($normalized, 0, 31) . '_' . bin2hex(random_bytes(4));
    }
}
