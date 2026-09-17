<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Repositories;

use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaProviderCache;

interface MediaProviderCacheRepositoryInterface
{
    public function get(string $provider, string $providerItemId, string $mediaType): ?MediaProviderCache;
    public function set(string $provider, string $providerItemId, string $mediaType, array $payload, int $ttlSeconds = 86400): void;
    public function delete(string $provider, string $providerItemId, string $mediaType): bool;
    public function clearExpired(): int;
}
