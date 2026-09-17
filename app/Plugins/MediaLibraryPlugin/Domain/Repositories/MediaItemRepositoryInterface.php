<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Repositories;

use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaItem;

interface MediaItemRepositoryInterface
{
    public function findById(int $id): ?MediaItem;
    public function findByMalId(int $malId, string $type): ?MediaItem;
    public function findByKitsuId(string $kitsuId, string $type): ?MediaItem;
    public function findByMangadexId(string $mangadexId): ?MediaItem;
    public function findByMangaupdatesId(string $mangaupdatesId): ?MediaItem;
    public function save(MediaItem $item): int;
    public function update(MediaItem $item): bool;
    public function delete(int $id): bool;
    public function paginate(string $tenantId = 'default', int $page = 1, int $perPage = 20, array $filters = []): array;
    public function count(string $tenantId = 'default', array $filters = []): int;
}
