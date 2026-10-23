<?php

declare(strict_types=1);

namespace App\Modules\Forum\Infrastructure\Persistence;

use App\Application\Contracts\CategoryCountQueryInterface;
use App\Database\Connection;
use App\Database\Query\Expression;
use App\Database\Query\JoinClause;
use App\Database\Query\QueryBuilder;

final readonly class DatabaseCategoryCountQuery implements CategoryCountQueryInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function countsByCategory(): array
    {
        $threadRows = (new QueryBuilder($this->connection))
            ->table('threads')
            ->select('category_id', new Expression('COUNT(*) as cnt'))
            ->whereNull('deleted_at')
            ->groupBy('category_id')
            ->get();

        $threadCounts = [];
        foreach ($threadRows as $row) {
            $catId = (int)($row['category_id'] ?? 0);
            $threadCounts[$catId] = (int)($row['cnt'] ?? 0);
        }

        $postRows = (new QueryBuilder($this->connection))
            ->table('posts', 'p')
            ->select('t.category_id', new Expression('COUNT(p.id) as cnt'))
            ->join('threads as t', function (JoinClause $join): void {
                $join->on('p.thread_id', '=', 't.id');
            })
            ->whereNull('p.deleted_at')
            ->whereNull('t.deleted_at')
            ->groupBy('t.category_id')
            ->get();

        $postCounts = [];
        foreach ($postRows as $row) {
            $catId = (int)($row['category_id'] ?? 0);
            $postCounts[$catId] = (int)($row['cnt'] ?? 0);
        }

        $categoryIds = array_unique(array_merge(array_keys($threadCounts), array_keys($postCounts)));
        $counts = [];

        foreach ($categoryIds as $categoryId) {
            $counts[(int)$categoryId] = [
                'threads' => (int)($threadCounts[$categoryId] ?? 0),
                'posts' => (int)($postCounts[$categoryId] ?? 0),
            ];
        }

        return $counts;
    }
}

