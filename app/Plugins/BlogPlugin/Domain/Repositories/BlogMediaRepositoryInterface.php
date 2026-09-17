<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Repositories;

use App\Plugins\BlogPlugin\Domain\Entities\BlogMedia;

interface BlogMediaRepositoryInterface
{
    public function findById(int $id): ?BlogMedia;
    public function findByChecksum(string $checksum, string $tenantId = 'default'): ?BlogMedia;
    public function save(BlogMedia $media): int;
    public function delete(int $id): bool;
    public function findByAuthor(int $authorId, string $tenantId = 'default'): array;
}
