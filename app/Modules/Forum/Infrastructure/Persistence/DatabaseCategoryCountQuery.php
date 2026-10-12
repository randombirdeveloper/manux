<?php

declare(strict_types=1);

namespace App\Modules\Forum\Infrastructure\Persistence;

use App\Application\Contracts\CategoryCountQueryInterface;
use App\Database\Connection;
use PDO;

final readonly class DatabaseCategoryCountQuery implements CategoryCountQueryInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function countsByCategory(): array
    {
        $pdo = $this->connection->getPdo();
        if (!$pdo instanceof PDO) {
            return [];
        }

        $threadCounts = $pdo->query('SELECT category_id, COUNT(*) as cnt FROM threads WHERE deleted_at IS NULL GROUP BY category_id')->fetchAll(PDO::FETCH_KEY_PAIR);
        $postCounts = $pdo->query('SELECT t.category_id, COUNT(p.id) as cnt FROM posts p INNER JOIN threads t ON p.thread_id = t.id WHERE p.deleted_at IS NULL AND t.deleted_at IS NULL GROUP BY t.category_id')->fetchAll(PDO::FETCH_KEY_PAIR);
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
