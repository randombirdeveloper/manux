<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Repositories;

use App\Plugins\BlogPlugin\Domain\Entities\BlogPostRevision;

interface BlogPostRevisionRepositoryInterface
{
    public function findById(int $id): ?BlogPostRevision;
    public function findByIds(array $ids): array;
    public function findLatestByPostId(int $postId): ?BlogPostRevision;
    public function findByPostIdAndNumber(int $postId, int $revisionNumber): ?BlogPostRevision;
    public function save(BlogPostRevision $revision): int;
    public function update(BlogPostRevision $revision): bool;
    public function getRevisionsByPostId(int $postId): array;
    public function getPendingReviews(string $tenantId = 'default'): array;
    public function syncCategories(int $revisionId, array $categoryIds): void;
    public function syncTags(int $revisionId, array $tagIds): void;
    public function syncMedia(int $revisionId, array $mediaIds): void;
    public function getCategoryIds(int $revisionId): array;
    public function getTagIds(int $revisionId): array;
    public function getMediaIds(int $revisionId): array;
}
