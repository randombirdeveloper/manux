<?php

declare(strict_types=1);

namespace App\Plugins\EpisodeDiscussionPlugin\Services;

use App\Plugins\Contracts\ReleaseSourceInterface;

final class EpisodeReleaseManager implements ReleaseSourceInterface
{
    private array $scheduledReleases = [];

    public function getSourceKey(): string
    {
        return 'episode_discussion';
    }

    public function fetchLatestReleases(array $seriesConfig = []): array
    {
        return $this->scheduledReleases;
    }

    public function fetchAiringSchedule(string $season, int $year): array
    {
        return [];
    }

    public function scheduleRelease(array $release): void
    {
        $this->scheduledReleases[] = $release;
    }
}
