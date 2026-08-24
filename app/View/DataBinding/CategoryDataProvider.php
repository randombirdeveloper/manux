<?php

declare(strict_types=1);

namespace App\View\DataBinding;

use App\Database\Connection;
use PDO;

class CategoryDataProvider implements DataProviderInterface
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? new Connection();
    }

    public function getName(): string
    {
        return 'categories';
    }

    public function getData(array $params = []): array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->query("SELECT id, name, slug, description FROM categories ORDER BY name ASC");
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }
}

