<?php

declare(strict_types=1);

namespace App\Database\Query\Concerns;

use App\Database\MemoryPdo;
use PDO;

trait ExecutesQueries
{
    public function get(): array
    {
        return $this->executor->get($this);
    }

    public function first(): ?array
    {
        return $this->executor->first($this);
    }

    public function value(string $column): mixed
    {
        return $this->executor->value($this, $column);
    }

    public function pluck(string $column, ?string $key = null): array
    {
        return $this->executor->pluck($this, $column, $key);
    }

    public function count(string $column = '*'): int
    {
        return $this->executor->count($this, $column);
    }

    public function countDistinct(string $column): int
    {
        return $this->executor->countDistinct($this, $column);
    }

    public function sum(string $column): int|float
    {
        return $this->executor->sum($this, $column);
    }

    public function avg(string $column): int|float
    {
        return $this->executor->avg($this, $column);
    }

    public function min(string $column): mixed
    {
        return $this->executor->min($this, $column);
    }

    public function max(string $column): mixed
    {
        return $this->executor->max($this, $column);
    }

    public function exists(): bool
    {
        return $this->executor->exists($this);
    }

    public function paginate(int $perPage = 15, int $page = 1): array
    {
        return $this->executor->paginate($this, $perPage, $page);
    }

    public function insert(array $values): bool
    {
        return $this->executor->insert($this, $values);
    }

    public function insertGetId(array $values): int|string
    {
        return $this->executor->insertGetId($this, $values);
    }

    public function batchInsert(array $rows): int
    {
        return $this->executor->batchInsert($this, $rows);
    }

    public function update(array $values): int
    {
        return $this->executor->update($this, $values);
    }

    public function delete(): int
    {
        return $this->executor->delete($this);
    }

    public function upsert(array $data, array $uniqueKeys, array $updateColumns = []): int
    {
        return $this->executor->upsert($this, $data, $uniqueKeys, $updateColumns);
    }

    public function getPdo(): PDO|MemoryPdo
    {
        return $this->executor->getPdo();
    }

    public function getDriverName(): string
    {
        return $this->executor->getDriverName();
    }
}
