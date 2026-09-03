<?php

declare(strict_types=1);

namespace App\View\DataBinding;

use App\Database\Connection;
use PDO;
use Throwable;

class ThreadDataProvider implements DataProviderInterface
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? new Connection();
    }

    public function getName(): string
    {
        return 'threads';
    }

    public function getData(array $params = []): array
    {
        $limit = (int)($params['limit'] ?? 10);
        $offset = max(0, (int)($params['offset'] ?? 0));
        $limit = max(1, min($limit, 100));
        try {
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->query("SELECT id, title, slug, views, created_at FROM threads WHERE is_locked = 0 ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}");
            return $stmt ? $stmt->fetchAll(PDO::FETCH_OBJ) : [];
        } catch (Throwable $e) {
            app(\App\Logging\Logger::class)->warning($e->getMessage(), ['provider' => 'threads']);
            return [];
        }
    }
}
