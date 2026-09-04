<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\OAuthIdentityRepositoryInterface as LegacyOAuthIdentityRepositoryInterface;
use App\Domain\Entities\OAuthIdentity;
use App\Modules\IdentityAccess\Domain\Repository\OAuthIdentityRepositoryInterface;

final class EntityOAuthIdentityRepository implements OAuthIdentityRepositoryInterface, LegacyOAuthIdentityRepositoryInterface
{
    public function __construct(private readonly EntityStoreInterface $store)
    {
    }

    public function findByProviderIdentity(string $provider, string $providerUserId): ?OAuthIdentity
    {
        return $this->findByProvider($provider, $providerUserId);
    }

    public function findByProvider(string $provider, string $providerUserId): ?OAuthIdentity
    {
        $identity = $this->store->findOneBy(OAuthIdentity::class, [
            'provider' => $provider,
            'provider_user_id' => $providerUserId,
        ]);
        return $identity instanceof OAuthIdentity ? $identity : null;
    }

    public function findByUserAndProvider(int $userId, string $provider): ?OAuthIdentity
    {
        $identity = $this->store->findOneBy(OAuthIdentity::class, [
            'user_id' => $userId,
            'provider' => $provider,
        ]);
        return $identity instanceof OAuthIdentity ? $identity : null;
    }

    public function findByUser(int $userId): array
    {
        return $this->store->findBy(OAuthIdentity::class, [
            'user_id' => $userId,
        ]);
    }

    public function save(OAuthIdentity $identity): void
    {
        $this->store->save($identity);
    }

    public function delete(OAuthIdentity $identity): void
    {
        $this->store->delete($identity);
    }
}
