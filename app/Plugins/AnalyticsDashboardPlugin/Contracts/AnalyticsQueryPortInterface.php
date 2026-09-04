<?php

declare(strict_types=1);

namespace App\Plugins\AnalyticsDashboardPlugin\Contracts;

interface AnalyticsQueryPortInterface
{
    public function snapshot(int $days = 30): array;
}
