<?php

declare(strict_types=1);

namespace App\Plugins\Ports;

interface UserProgressPort
{
    public function getUserProgress(int $userId, int $mediaId, string $tenantId = 'default'): ?array;

    public function updateUserProgress(
        int $userId,
        int $mediaId,
        int $progress = 0,
        float|int|null $progressChapters = 0.0,
        int|string|null $progressVolumes = 0,
        ?float $score = null,
        ?string $status = null,
        ?string $notes = null,
        string $tenantId = 'default'
    ): bool;

    public function isUserAtOrBeyondEpisode(int $userId, int $mediaId, float $episodeNumber, string $tenantId = 'default'): bool;

    public function isUserAtOrBeyondChapter(int $userId, int $mediaId, float $chapterNumber, string $tenantId = 'default'): bool;

    public function getWatchedEpisodesCount(int $userId, string $tenantId = 'default'): int;

    public function getReadChaptersCount(int $userId, string $tenantId = 'default'): int;
}
