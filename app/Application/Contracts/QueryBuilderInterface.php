<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Database\Query\Expression;
use Closure;

interface QueryBuilderInterface
{
    public function select(string|Expression ...$columns): self;

    public function distinct(): self;

    public function where(string|Closure $column, mixed $operator = null, mixed $value = null): self;

    public function whereIn(string $column, array|Closure|QueryBuilderInterface $values, string $boolean = 'AND', bool $not = false): self;

    public function whereNull(string $column, string $boolean = 'AND', bool $not = false): self;

    public function whereColumn(string $first, mixed $operator = null, ?string $second = null, string $boolean = 'AND'): self;

    public function whereExists(QueryBuilderInterface|Closure $callback, string $boolean = 'AND', bool $not = false): self;

    public function whereNotExists(QueryBuilderInterface|Closure $callback, string $boolean = 'AND'): self;

    public function orderBy(string $column, string $direction = 'ASC'): self;

    public function selectSub(QueryBuilderInterface|Closure|string $query, string $as): self;

    public function limit(int $limit): self;

    public function offset(int $offset): self;

    public function pluck(string $column, ?string $key = null): array;

    public function get(): array;

    public function first(): ?array;

    public function count(string $columns = '*'): int;

    public function toSql(): string;

    public function getBindings(): array;
}
