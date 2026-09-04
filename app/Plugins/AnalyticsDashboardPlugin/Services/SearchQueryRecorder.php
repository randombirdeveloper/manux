<?php

declare(strict_types=1);

namespace App\Plugins\AnalyticsDashboardPlugin\Services;

use App\Application\Contracts\SearchQueryRecorderInterface;
use App\Plugins\AnalyticsDashboardPlugin\Contracts\SearchQueryLogRepositoryInterface;

final class SearchQueryRecorder implements SearchQueryRecorderInterface
{
    public function __construct(private readonly SearchQueryLogRepositoryInterface $repository)
    {
    }

    public function record(string $indexName, string $query, int $resultCount): void
    {
        $this->repository->record($indexName, $query, $resultCount);
    }
}
