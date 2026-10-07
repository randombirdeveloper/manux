<?php

declare(strict_types=1);

namespace App\Modules\Migration\Application\Port;

interface DirectDatabaseWriterInterface
{
    public function insert(string $table, array $data): int|string;

    public function insertBatch(string $table, array $rows): void;

    public function update(string $table, array $data, string $where, array $params = []): int;

    public function execute(string $sql, array $params = []): int;

    public function deleteByIds(string $table, array $ids, string $idColumn = 'id'): int;

    public function updateByIds(string $table, array $data, array $ids, string $idColumn = 'id'): int;

    public function deleteWhere(string $table, string $where, array $params = []): int;

    public function queryRows(string $sql, array $params = []): array;

    public function queryValue(string $sql, array $params = []): mixed;

    public function countOrphanPosts(): int;

    public function countOrphanThreads(): int;

    public function beginTransaction(): void;

    public function commit(): void;

    public function rollBack(): void;
}
