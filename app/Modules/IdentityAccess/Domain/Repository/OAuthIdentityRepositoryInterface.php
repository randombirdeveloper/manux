<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Domain\Repository;

use App\Domain\Entities\OAuthIdentity;

interface OAuthIdentityRepositoryInterface
{
    public function findByProvider(string $provider, string $providerUserId): ?OAuthIdentity;

    public function findByProviderIdentity(string $provider, string $providerUserId): ?OAuthIdentity;

    public function findByUserAndProvider(int $userId, string $provider): ?OAuthIdentity;

    public function findByUser(int $userId): array;

    public function save(OAuthIdentity $identity): void;

    public function delete(OAuthIdentity $identity): void;
}
