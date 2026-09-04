<?php

declare(strict_types=1);

namespace App\Plugins\AnalyticsDashboardPlugin\Contracts;

interface SearchQueryLogRepositoryInterface
{
    public function record(string $indexName, string $query, int $resultCount): void;
}
