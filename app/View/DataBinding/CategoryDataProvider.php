<?php

declare(strict_types=1);

namespace App\View\DataBinding;

use App\Database\Connection;
use PDO;
use Throwable;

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
        try {
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->query("SELECT id, name, slug, description FROM categories ORDER BY name ASC");
            return $stmt ? $stmt->fetchAll(PDO::FETCH_OBJ) : [];
        } catch (Throwable $e) {
            app(\App\Logging\Logger::class)->warning($e->getMessage(), ['provider' => 'categories']);
            return [];
        }
    }
}
