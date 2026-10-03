<?php

declare(strict_types=1);

namespace App\Tenancy;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use PDO;

final class TenantScopedQueryBuilder
{
    private QueryBuilder $builder;
    private string $tenantId;
    private bool $scopeEnabled = true;
    private bool $scopeApplied = false;
    private string $tenantColumn = 'tenant_id';

    public function __construct(
        QueryBuilder|Connection|PDO|MemoryPdo|null $source = null,
        ?string $tenantId = null
    ) {
        if ($source instanceof QueryBuilder) {
            $this->builder = $source;
        } else {
            $this->builder = new QueryBuilder($source);
        }

        $this->tenantId = $tenantId ?? TenantContext::getTenantId();
    }

    public function __clone()
    {
        $this->builder = clone $this->builder;
    }

    public function table(string $table, ?string $alias = null): self
    {
        $this->builder->table($table, $alias);
        return $this;
    }

    public function from(string $table, ?string $alias = null): self
    {
        $this->builder->from($table, $alias);
        return $this;
    }

    public function select(string ...$columns): self
    {
        $this->builder->select(...$columns);
        return $this;
    }

    public function where(string $column, string $operator, mixed $value = null): self
    {
        $this->builder->where($column, $operator, $value);
        return $this;
    }

    public function orWhere(string $column, string $operator, mixed $value = null): self
    {
        $this->builder->orWhere($column, $operator, $value);
        return $this;
    }

    public function whereIn(string $column, array $values): self
    {
        $this->builder->whereIn($column, $values);
        return $this;
    }

    public function whereNull(string $column): self
    {
        $this->builder->whereNull($column);
        return $this;
    }

    public function whereNotNull(string $column): self
    {
        $this->builder->whereNotNull($column);
        return $this;
    }

    public function join(string $table, string $first, string $operator, string $second): self
    {
        $this->builder->join($table, $first, $operator, $second);
        return $this;
    }

    public function leftJoin(string $table, string $first, string $operator, string $second): self
    {
        $this->builder->leftJoin($table, $first, $operator, $second);
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $this->builder->orderBy($column, $direction);
        return $this;
    }

    public function groupBy(string ...$columns): self
    {
        $this->builder->groupBy(...$columns);
        return $this;
    }

    public function limit(int $limit): self
    {
        $this->builder->limit($limit);
        return $this;
    }

    public function offset(int $offset): self
    {
        $this->builder->offset($offset);
        return $this;
    }

    public function withoutTenantScope(): self
    {
        $clone = clone $this;
        $clone->scopeEnabled = false;
        return $clone;
    }

    public function withTenantId(string $tenantId): self
    {
        $clone = clone $this;
        $clone->tenantId = $tenantId;
        return $clone;
    }

    public function getTenantId(): string
    {
        return $this->tenantId;
    }

    public function isScopeEnabled(): bool
    {
        return $this->scopeEnabled;
    }

    public function get(): array
    {
        $this->applyScope();
        return $this->builder->get();
    }

    public function first(): ?array
    {
        $this->applyScope();
        return $this->builder->first();
    }

    public function count(): int
    {
        $this->applyScope();
        return $this->builder->count();
    }

    public function insert(array $values): mixed
    {
        if ($this->scopeEnabled && !isset($values[$this->tenantColumn])) {
            $values[$this->tenantColumn] = $this->tenantId;
        }

        return $this->builder->insert($values);
    }

    public function update(array $values): int
    {
        $this->applyScope();
        return $this->builder->update($values);
    }

    public function delete(): int
    {
        $this->applyScope();
        return $this->builder->delete();
    }

    public function toSql(): string
    {
        $this->applyScope();
        return $this->builder->toSql();
    }

    public function getBindings(): array
    {
        $this->applyScope();
        return $this->builder->getBindings();
    }

    public function getRawBuilder(): QueryBuilder
    {
        return $this->builder;
    }

    private function applyScope(): void
    {
        if ($this->scopeApplied) {
            return;
        }

        $this->scopeApplied = true;

        if ($this->scopeEnabled && $this->tenantId !== '' && $this->tenantId !== 'global') {
            $this->builder->where($this->tenantColumn, '=', $this->tenantId);
        }
    }
}
