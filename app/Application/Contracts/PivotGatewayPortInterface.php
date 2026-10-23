<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface PivotGatewayPortInterface
{
    public function syncPivot(string $table, string $foreignKey, int|string $foreignId, string $relatedKey, array $relatedIds): void;

    public function getPivotColumn(string $table, string $foreignKey, int|string $foreignId, string $valueColumn): array;

    public function deletePivot(string $table, string $foreignKey, int|string $foreignId): int;

    public function tableUpsert(string $table, array $data, array $uniqueKeys): void;

    public function tableFindOne(string $table, array $criteria = []): ?array;

    public function tableFind(string $table, array $criteria = [], array $orderBy = [], ?int $limit = null, ?int $offset = null): array;

    public function tableDelete(string $table, array $criteria = []): int;

    public function query(string $table, ?string $alias = null): QueryBuilderInterface;

    public function batchInsert(string $table, array $rows): int;
}
