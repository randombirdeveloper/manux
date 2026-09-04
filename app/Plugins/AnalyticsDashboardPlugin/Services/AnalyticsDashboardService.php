<?php

declare(strict_types=1);

namespace App\Plugins\AnalyticsDashboardPlugin\Services;

use App\Plugins\AnalyticsDashboardPlugin\Contracts\AnalyticsQueryPortInterface;

final class AnalyticsDashboardService
{
    public function __construct(private readonly AnalyticsQueryPortInterface $queryPort)
    {
    }

    public function snapshot(int $days = 30): array
    {
        return $this->queryPort->snapshot($days);
    }
}
