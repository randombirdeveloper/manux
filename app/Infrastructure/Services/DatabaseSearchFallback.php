<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\SearchFallbackInterface;
use App\Database\Connection;
use PDO;

final class DatabaseSearchFallback implements SearchFallbackInterface
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function search(string $indexName, string $query, int $limit): array
    {
        $definition = $this->definition($indexName);
        $boundedLimit = max(1, min($limit, 100));
        $pdo = $this->connection->getPdo();
        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $usesFulltext = in_array($driver, ['mysql', 'mariadb'], true) && $definition['fulltext'];
        $predicate = $usesFulltext
            ? 'MATCH (' . implode(', ', $definition['fields']) . ') AGAINST (:query IN BOOLEAN MODE)'
            : implode(' OR ', array_map(static fn(string $field): string => "LOWER({$field}) LIKE :pattern", $definition['fields']));
        $sql = "SELECT * FROM {$definition['table']} WHERE ({$predicate}) ORDER BY id DESC LIMIT {$boundedLimit}";
        $statement = $pdo->prepare($sql);
        if ($statement === false) {
            return [];
        }

        $params = $usesFulltext
            ? ['query' => $query]
            : ['pattern' => '%' . mb_strtolower($query) . '%'];
        $statement->execute($params);
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn(array $row): array => $this->withHighlight($row, $definition['fields'], $query), $rows);
    }

    private function definition(string $indexName): array
    {
        return match ($indexName) {
            'posts' => ['table' => 'posts', 'fields' => ['content'], 'fulltext' => true],
            'users' => ['table' => 'users', 'fields' => ['username', 'email'], 'fulltext' => false],
            'categories' => ['table' => 'categories', 'fields' => ['name', 'description'], 'fulltext' => false],
            default => ['table' => 'threads', 'fields' => ['title'], 'fulltext' => true],
        };
    }

    private function withHighlight(array $row, array $fields, string $query): array
    {
        foreach ($fields as $field) {
            $value = (string)($row[$field] ?? '');
            $position = mb_stripos($value, $query);
            if ($position === false) {
                continue;
            }

            $start = max(0, $position - 60);
            $row['highlight'] = [$field => mb_substr($value, $start, min(180, mb_strlen($value) - $start))];
            break;
        }

        $row['highlight'] ??= [];
        return $row;
    }
}
