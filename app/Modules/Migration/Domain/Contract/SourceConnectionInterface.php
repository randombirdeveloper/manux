<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\Contract;

interface SourceConnectionInterface
{
    public function query(string $sql, array $params = []): array;

    public function fetchOne(string $sql, array $params = []): ?array;

    public function fetchValue(string $sql, array $params = []): mixed;

    public function getTables(): array;

    public function getTableColumns(string $tableName): array;

    public function getRowCount(string $tableName, ?string $where = null, array $params = []): int;

    public function getSampleRows(string $tableName, int $limit = 5): array;

    public function findColumnValue(string $tableName, string $keyColumn, string|int $keyValue, string $valueColumn): mixed;

    public function readKeysetBatch(string $tableName, string $primaryKey, int $afterId, int $limit): array;

    public function getTablePrefix(): string;

    public function getPdo(): ?object;

    public function disconnect(): void;
}
