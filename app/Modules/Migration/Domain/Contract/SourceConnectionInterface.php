<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\Contract;

use PDO;

interface SourceConnectionInterface
{
    public function query(string $sql, array $params = []): array;

    public function fetchOne(string $sql, array $params = []): ?array;

    public function fetchValue(string $sql, array $params = []): mixed;

    public function getTables(): array;

    public function getTableColumns(string $tableName): array;

    public function getRowCount(string $tableName, ?string $where = null, array $params = []): int;

    public function getSampleRows(string $tableName, int $limit = 5): array;

    public function getTablePrefix(): string;

    public function getPdo(): ?PDO;

    public function disconnect(): void;
}
