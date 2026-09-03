<?php

declare(strict_types=1);

namespace App\Plugins\AnalyticsDashboardPlugin\Services;

use App\Application\Contracts\SearchQueryRecorderInterface;
use App\Database\Connection;
use Throwable;

final class SearchQueryRecorder implements SearchQueryRecorderInterface
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function record(string $indexName, string $query, int $resultCount): void
    {
        $query = mb_substr(trim($query), 0, 255);
        if ($query === '') {
            return;
        }
        try {
            $statement = $this->connection->getPdo()->prepare('INSERT INTO search_query_logs (index_name, query, result_count, searched_at) VALUES (:index_name, :query, :result_count, :searched_at)');
            $statement?->execute(['index_name' => mb_substr($indexName, 0, 80), 'query' => $query, 'result_count' => max(0, $resultCount), 'searched_at' => date('Y-m-d H:i:s')]);
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
        }
    }
}
