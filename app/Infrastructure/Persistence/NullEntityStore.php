<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\QueryBuilderInterface;
use App\Database\Query\Expression;
use Closure;

final class NullEntityStore implements EntityStoreInterface
{
    public function persist(object $entity): void
    {
    }

    public function remove(object $entity): void
    {
    }

    public function save(object $entity): void
    {
    }

    public function delete(object $entity): void
    {
    }

    public function flush(): void
    {
    }

    public function find(string $entityClass, mixed $id): ?object
    {
        return null;
    }

    public function findOneBy(string $entityClass, array $criteria = []): ?object
    {
        return null;
    }

    public function findAll(string $entityClass, array $criteria = [], array $orderBy = []): array
    {
        return [];
    }

    public function findBy(string $entityClass, array $criteria = [], array $orderBy = [], ?int $limit = null, ?int $offset = null): array
    {
        return [];
    }

    public function chunk(string $entityClass, int $chunkSize, callable $callback, array $criteria = []): void
    {
    }

    public function count(string $entityClass, array $criteria = []): int
    {
        return 0;
    }

    public function exists(string $entityClass, array $criteria = []): bool
    {
        return false;
    }

    public function countGroupedBy(string $entityClass, string $groupByField, array $criteria = []): array
    {
        return [];
    }

    public function findLatestGroupedWithUser(string $entityClass, string $groupField, array $parentIds, string $userField = 'user_id'): array
    {
        return [];
    }

    public function pluck(string $entityClass, string $column, array $criteria = [], array $orderBy = [], ?int $limit = null): array
    {
        return [];
    }

    public function sum(string $entityClass, string $field, array $criteria = []): int
    {
        return 0;
    }

    public function increment(string $entityClass, string $field, int|float $amount = 1, array $criteria = []): int
    {
        return 0;
    }

    public function decrement(string $entityClass, string $field, int|float $amount = 1, array $criteria = []): int
    {
        return 0;
    }

    public function updateWhere(string $entityClass, array $values, array $criteria = []): int
    {
        return 0;
    }

    public function deleteWhere(string $entityClass, array $criteria = []): int
    {
        return 0;
    }

    public function transactional(callable $operation): mixed
    {
        return $operation();
    }

    public function clear(): void
    {
    }

    public function syncPivot(string $table, string $foreignKey, int|string $foreignId, string $relatedKey, array $relatedIds): void
    {
    }

    public function getPivotColumn(string $table, string $foreignKey, int|string $foreignId, string $valueColumn): array
    {
        return [];
    }

    public function deletePivot(string $table, string $foreignKey, int|string $foreignId): int
    {
        return 0;
    }

    public function tableUpsert(string $table, array $data, array $uniqueKeys): void
    {
    }

    public function tableFindOne(string $table, array $criteria = []): ?array
    {
        return null;
    }

    public function tableFind(string $table, array $criteria = [], array $orderBy = [], ?int $limit = null, ?int $offset = null): array
    {
        return [];
    }

    public function tableDelete(string $table, array $criteria = []): int
    {
        return 0;
    }

    public function query(string $table, ?string $alias = null): QueryBuilderInterface
    {
        return new class () implements QueryBuilderInterface {
            public function select(string|Expression ...$columns): QueryBuilderInterface
            {
                return $this;
            }
            public function distinct(): QueryBuilderInterface
            {
                return $this;
            }
            public function where(string|Closure $column, mixed $operator = null, mixed $value = null): QueryBuilderInterface
            {
                return $this;
            }
            public function whereIn(string $column, array|Closure|QueryBuilderInterface $values, string $boolean = 'AND', bool $not = false): QueryBuilderInterface
            {
                return $this;
            }
            public function whereNull(string $column, string $boolean = 'AND', bool $not = false): QueryBuilderInterface
            {
                return $this;
            }
            public function whereColumn(string $first, mixed $operator = null, ?string $second = null, string $boolean = 'AND'): QueryBuilderInterface
            {
                return $this;
            }
            public function whereExists(QueryBuilderInterface|Closure $callback, string $boolean = 'AND', bool $not = false): QueryBuilderInterface
            {
                return $this;
            }
            public function whereNotExists(QueryBuilderInterface|Closure $callback, string $boolean = 'AND'): QueryBuilderInterface
            {
                return $this;
            }
            public function orderBy(string $column, string $direction = 'ASC'): QueryBuilderInterface
            {
                return $this;
            }
            public function selectSub(QueryBuilderInterface|Closure|string $query, string $as): QueryBuilderInterface
            {
                return $this;
            }
            public function limit(int $limit): QueryBuilderInterface
            {
                return $this;
            }
            public function offset(int $offset): QueryBuilderInterface
            {
                return $this;
            }
            public function pluck(string $column, ?string $key = null): array
            {
                return [];
            }
            public function get(): array
            {
                return [];
            }
            public function first(): ?array
            {
                return null;
            }
            public function count(string $columns = '*'): int
            {
                return 0;
            }
            public function toSql(): string
            {
                return '';
            }
            public function getBindings(): array
            {
                return [];
            }
        };
    }

    public function batchInsert(string $table, array $rows): int
    {
        return 0;
    }
}
