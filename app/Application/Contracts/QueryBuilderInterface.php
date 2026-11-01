<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Database\Query\Expression;
use Closure;

interface QueryBuilderInterface
{
    public function table(string $table, ?string $alias = null): self;

    public function from(string $table, ?string $alias = null): self;

    public function select(string|Expression ...$columns): self;

    public function distinct(): self;

    public function join(string $table, string|Closure $first, ?string $operator = null, string|Expression|null $second = null, ?string $alias = null): self;

    public function leftJoin(string $table, string|Closure $first, ?string $operator = null, string|Expression|null $second = null, ?string $alias = null): self;

    public function rightJoin(string $table, string|Closure $first, ?string $operator = null, string|Expression|null $second = null, ?string $alias = null): self;

    public function where(string|Closure $column, mixed $operator = null, mixed $value = null): self;

    public function orWhere(string|Closure $column, mixed $operator = null, mixed $value = null): self;

    public function whereIn(string $column, array|Closure|QueryBuilderInterface $values, string $boolean = 'AND', bool $not = false): self;

    public function whereNotIn(string $column, array|Closure|QueryBuilderInterface $values, string $boolean = 'AND'): self;

    public function orWhereIn(string $column, array|Closure|QueryBuilderInterface $values): self;

    public function whereNull(string $column, string $boolean = 'AND', bool $not = false): self;

    public function whereNotNull(string $column, string $boolean = 'AND'): self;

    public function orWhereNull(string $column): self;

    public function orWhereNotNull(string $column): self;

    public function whereLike(string $column, string $value, string $boolean = 'AND'): self;

    public function orWhereLike(string $column, string $value): self;

    public function whereColumn(string $first, mixed $operator = null, ?string $second = null, string $boolean = 'AND'): self;

    public function whereExists(QueryBuilderInterface|Closure $callback, string $boolean = 'AND', bool $not = false): self;

    public function whereNotExists(QueryBuilderInterface|Closure $callback, string $boolean = 'AND'): self;

    public function groupBy(string ...$columns): self;

    public function orderBy(string $column, string $direction = 'ASC'): self;

    public function orderByRaw(string $sql, array $bindings = []): self;

    public function selectSub(QueryBuilderInterface|Closure|string $query, string $as): self;

    public function limit(int $limit): self;

    public function offset(int $offset): self;

    public function pluck(string $column, ?string $key = null): array;

    public function get(): array;

    public function first(): ?array;

    public function value(string $column): mixed;

    public function exists(): bool;

    public function count(string $columns = '*'): int;

    public function insert(array $values): bool;

    public function insertGetId(array $values): int|string;

    public function batchInsert(array $rows): int;

    public function update(array $values): int;

    public function increment(string $column, int|float $amount = 1, array $extra = []): int;

    public function decrement(string $column, int|float $amount = 1, array $extra = []): int;

    public function delete(): int;

    public function upsert(array $data, array $uniqueKeys, array $updateColumns = []): int;

    public function toSql(): string;

    public function getBindings(): array;
}
