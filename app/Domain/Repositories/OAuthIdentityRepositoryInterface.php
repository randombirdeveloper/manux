<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\OAuthIdentity;

interface OAuthIdentityRepositoryInterface
{
    public function findByProvider(string $provider, string $providerUserId): ?OAuthIdentity;

    public function findByUser(int $userId): array;

    public function save(OAuthIdentity $identity): void;

    public function delete(OAuthIdentity $identity): void;
}
