<?php

declare(strict_types=1);

namespace App\Plugins\Contracts;

interface ReleaseSourceInterface
{
    public function getSourceKey(): string;

    public function fetchLatestReleases(array $seriesConfig = []): array;

    public function fetchAiringSchedule(string $season, int $year): array;
}
