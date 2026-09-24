<?php

declare(strict_types=1);

namespace App\Plugins\EpisodeDiscussionPlugin\Repositories;

interface EpisodeReleaseRepositoryInterface
{
    public function getPendingReleases(int $beforeTimestamp, string $tenantId = 'default'): array;

    public function isReleaseTracked(string $sourceKey, string $releaseId, string $tenantId = 'default'): bool;

    public function isThreadCreated(int $mediaId, float $episodeNumber, string $tenantId = 'default'): bool;

    public function saveRelease(array $releaseData): bool;

    public function markPublished(int $id, int $threadId): bool;

    public function markSkipped(int $id, string $reason): bool;

    public function markFailed(int $id, string $errorMessage): bool;
}
