<?php

declare(strict_types=1);

namespace App\Plugins\EpisodeDiscussionPlugin\ReleaseSources;

use App\Core\Path;
use App\Plugins\Contracts\ReleaseSourceInterface;

final class LocalScheduleReleaseSource implements ReleaseSourceInterface
{
    private string $scheduleFilePath;

    public function __construct(?string $scheduleFilePath = null)
    {
        $this->scheduleFilePath = $scheduleFilePath ?? Path::storage('app/releases/schedule.json');
    }

    public function getSourceKey(): string
    {
        return 'local_schedule';
    }

    public function fetchLatestReleases(array $seriesConfig = []): array
    {
        $items = [];
        if (isset($seriesConfig['local_releases']) && is_array($seriesConfig['local_releases'])) {
            $items = $seriesConfig['local_releases'];
        } elseif (is_file($this->scheduleFilePath)) {
            $raw = @file_get_contents($this->scheduleFilePath);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                $items = isset($decoded['releases']) && is_array($decoded['releases']) ? $decoded['releases'] : $decoded;
            }
        }

        if ($items === []) {
            return [];
        }

        $now = time();
        $releases = [];

        foreach ($items as $idx => $item) {
            if (!is_array($item)) {
                continue;
            }

            $title = trim((string)($item['media_title'] ?? ($item['title'] ?? '')));
            if ($title === '') {
                continue;
            }

            $releases[] = [
                'source_key' => $this->getSourceKey(),
                'release_id' => (string)($item['release_id'] ?? ('local_' . ($idx + 1))),
                'media_id' => (int)($item['media_id'] ?? ($idx + 1)),
                'media_title' => $title,
                'episode_number' => (float)($item['episode_number'] ?? ($item['episode'] ?? 1.0)),
                'airing_at' => (int)($item['airing_at'] ?? $now),
                'cover_image' => (string)($item['cover_image'] ?? ''),
                'site_url' => (string)($item['site_url'] ?? ''),
            ];
        }

        return $releases;
    }

    public function fetchAiringSchedule(string $season, int $year): array
    {
        return $this->fetchLatestReleases();
    }
}
