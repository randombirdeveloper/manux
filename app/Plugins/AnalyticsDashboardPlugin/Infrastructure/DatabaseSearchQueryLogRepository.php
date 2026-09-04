<?php

declare(strict_types=1);

namespace App\Plugins\AnalyticsDashboardPlugin\Infrastructure;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\EntityManager;
use App\Domain\Entities\SearchQueryLog;
use App\Plugins\AnalyticsDashboardPlugin\Contracts\SearchQueryLogRepositoryInterface;
use Throwable;

final class DatabaseSearchQueryLogRepository implements SearchQueryLogRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        if ($entityStore !== null) {
            $this->entityStore = $entityStore;
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new EntityManager();
        }
    }

    public function record(string $indexName, string $query, int $resultCount): void
    {
        $cleanQuery = mb_substr(trim($query), 0, 255);
        if ($cleanQuery === '') {
            return;
        }

        try {
            $log = new SearchQueryLog();
            $log->index_name = mb_substr($indexName, 0, 80);
            $log->query = $cleanQuery;
            $log->result_count = max(0, $resultCount);
            $log->searched_at = date('Y-m-d H:i:s');

            $this->entityStore->save($log);
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
        }
    }
}
