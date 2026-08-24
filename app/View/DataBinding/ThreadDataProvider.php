<?php

declare(strict_types=1);

namespace App\View\DataBinding;

use App\Database\Connection;
use PDO;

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
        $pdo = $this->connection->getPdo();

        $stmt = $pdo->prepare("SELECT id, title, slug, content, views, created_at FROM threads WHERE is_locked = 0 ORDER BY id DESC LIMIT :limit");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }
}
