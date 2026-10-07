<?php

declare(strict_types=1);

namespace App\Domain\Telemetry;

interface WebVitalRecorderInterface
{
    public function record(string $metric, float $value, string $rating, string $route, string $deviceClass, string $release = ''): bool;

    public function getAggregatedP75(int $days = 28): array;

    public function getDeploymentComparison(string $currentRelease, string $previousRelease): array;
}
