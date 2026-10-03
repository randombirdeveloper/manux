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

    public function pluck(string $column, ?string $key = null): array;

    public function get(): array;

    public function first(): ?array;

    public function count(string $columns = '*'): int;

    public function toSql(): string;

    public function getBindings(): array;
}
