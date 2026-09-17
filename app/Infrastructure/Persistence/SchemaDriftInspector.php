<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\SchemaDriftInspectorInterface;
use App\Database\Connection;
use App\Database\DatabaseInspectionService;
use App\Infrastructure\Persistence\Metadata\EntityMetadataRegistry;

final class SchemaDriftInspector implements SchemaDriftInspectorInterface
{
    private DatabaseInspectionService $inspectionService;

    public function __construct(
        private readonly Connection $connection,
        private readonly EntityMetadataRegistry $metadata,
        ?DatabaseInspectionService $inspectionService = null
    ) {
        $this->inspectionService = $inspectionService ?? new DatabaseInspectionService($this->connection);
    }

    public function inspect(): array
    {
        $tables = array_fill_keys($this->inspectionService->getTableNames(), true);
        $drift = [];

        foreach ($this->metadata->all() as $entity) {
            if (!isset($tables[$entity->table])) {
                $drift[] = ['kind' => 'missing_table', 'table' => $entity->table, 'column' => null];
                continue;
            }

            $columns = $this->inspectionService->getTableColumns($entity->table);
            foreach ($entity->columns as $property => $definition) {
                $column = (string)($definition['name'] ?? $property);
                if (!isset($columns[$column])) {
                    $drift[] = ['kind' => 'missing_column', 'table' => $entity->table, 'column' => $column];
                }
            }
        }

        return $drift;
    }
}
