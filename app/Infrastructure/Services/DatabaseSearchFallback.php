<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\SearchFallbackInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use PDO;

final class DatabaseSearchFallback implements SearchFallbackInterface
{
    private EntityManager $entityManager;

    public function __construct(
        private readonly Connection $connection,
        ?EntityManager $entityManager = null
    ) {
        $this->entityManager = $entityManager ?? new EntityManager($this->connection);
    }

    public function search(string $indexName, string $query, int $limit): array
    {
        $definition = $this->definition($indexName);
        $boundedLimit = max(1, min($limit, 100));
        $pdo = $this->connection->getPdo();
        $driver = $pdo instanceof PDO ? (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME) : 'sqlite';
        $usesFulltext = in_array($driver, ['mysql', 'mariadb'], true) && $definition['fulltext'];

        if ($usesFulltext) {
            $criteria = [
                '$fulltext' => [
                    'fields' => $definition['fields'],
                    'query' => $query,
                ],
            ];
        } else {
            $orClauses = [];
            foreach ($definition['fields'] as $field) {
                $orClauses[] = [$field => ['LIKE', '%' . $query . '%']];
            }
            $criteria = ['$or' => $orClauses];
        }

        $rows = $this->entityManager->tableFind(
            $definition['table'],
            $criteria,
            ['id' => 'DESC'],
            $boundedLimit
        );

        return array_map(function (array $row) use ($definition, $query): array {
            unset(
                $row['password_hash'],
                $row['two_factor_secret'],
                $row['two_factor_recovery_codes'],
                $row['remember_token'],
                $row['email_verification_token'],
                $row['password_reset_token']
            );
            return $this->withHighlight($row, $definition['fields'], $query);
        }, $rows);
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
