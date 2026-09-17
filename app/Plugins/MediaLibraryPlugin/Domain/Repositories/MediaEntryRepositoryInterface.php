<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Repositories;

use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaEntry;

interface MediaEntryRepositoryInterface
{
    public function findById(int $id): ?MediaEntry;
    public function findByUserAndMedia(int $userId, int $mediaItemId, string $tenantId = 'default'): ?MediaEntry;
    public function save(MediaEntry $entry): int;
    public function update(MediaEntry $entry): bool;
    public function delete(int $id): bool;
    public function getUserLibrary(int $userId, string $tenantId = 'default', array $filters = []): array;
    public function countUserLibrary(int $userId, string $tenantId = 'default', array $filters = []): int;
    public function getUserStatistics(int $userId, string $tenantId = 'default'): array;
}
