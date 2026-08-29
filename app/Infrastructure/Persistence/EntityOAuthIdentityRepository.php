<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\OAuthIdentityRepositoryInterface;
use App\Domain\Entities\OAuthIdentity;

final class EntityOAuthIdentityRepository implements OAuthIdentityRepositoryInterface
{
    public function __construct(private readonly EntityStoreInterface $store)
    {
    }

    public function findByProviderIdentity(string $provider, string $providerUserId): ?OAuthIdentity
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

    public function save(OAuthIdentity $identity): void
    {
        $this->store->save($identity);
    }
}
