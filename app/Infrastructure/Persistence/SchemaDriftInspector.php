<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\SchemaDriftInspectorInterface;
use App\Database\Connection;
use App\Infrastructure\Persistence\Metadata\EntityMetadataRegistry;
use PDO;

final class SchemaDriftInspector implements SchemaDriftInspectorInterface
{
    public function __construct(
        private readonly Connection $connection,
        private readonly EntityMetadataRegistry $metadata
    ) {
    }

    public function inspect(): array
    {
        $pdo = $this->connection->getPdo();
        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $tables = $this->tableNames($driver);
        $drift = [];

        foreach ($this->metadata->all() as $entity) {
            if (!isset($tables[$entity->table])) {
                $drift[] = ['kind' => 'missing_table', 'table' => $entity->table, 'column' => null];
                continue;
            }

            $columns = $this->columnNames($driver, $entity->table);
            foreach ($entity->columns as $property => $definition) {
                $column = (string)($definition['name'] ?? $property);
                if (!isset($columns[$column])) {
                    $drift[] = ['kind' => 'missing_column', 'table' => $entity->table, 'column' => $column];
                }
            }
        }

        return $drift;
    }

    private function tableNames(string $driver): array
    {
        $pdo = $this->connection->getPdo();
        $query = $driver === 'sqlite'
            ? "SELECT name FROM sqlite_master WHERE type = 'table'"
            : 'SHOW TABLES';
        $stmt = $pdo->query($query);
        $rows = $stmt !== false ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];

        return array_fill_keys(array_map('strval', $rows), true);
    }

    private function columnNames(string $driver, string $table): array
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $table) !== 1) {
            throw new \InvalidArgumentException(__('errors.invalid_schema_identifier'));
        }

        $pdo = $this->connection->getPdo();
        if ($driver === 'sqlite') {
            $stmt = $pdo->query('PRAGMA table_info("' . $table . '")');
            $rows = $stmt !== false ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            $names = array_column($rows, 'name');
        } else {
            $stmt = $pdo->query('SHOW COLUMNS FROM `' . $table . '`');
            $rows = $stmt !== false ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            $names = array_column($rows, 'Field');
        }

        return array_fill_keys(array_map('strval', $names), true);
    }
}
