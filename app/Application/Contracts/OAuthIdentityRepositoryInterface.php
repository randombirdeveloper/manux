<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Domain\Entities\OAuthIdentity;

interface OAuthIdentityRepositoryInterface
{
    public function findByProviderIdentity(string $provider, string $providerUserId): ?OAuthIdentity;

    public function findByUserAndProvider(int $userId, string $provider): ?OAuthIdentity;

    public function save(OAuthIdentity $identity): void;
}
