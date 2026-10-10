<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Repositories;

interface MediaListLikeRepositoryInterface
{
    public function addLike(string $kind, int $id, int $userId, string $tenantId = 'default'): int;

    public function removeLike(string $kind, int $id, int $userId, string $tenantId = 'default'): int;

    public function isLiked(string $kind, int $id, int $userId, string $tenantId = 'default'): bool;

    public function getLikeCount(string $kind, int $id, string $tenantId = 'default'): int;
}
