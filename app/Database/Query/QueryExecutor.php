<?php

declare(strict_types=1);

namespace App\Database\Query;

use App\Database\Connection;
use App\Database\MemoryPdo;
use PDO;
use Throwable;

class QueryExecutor
{
    private QueryMutator $mutator;

    public function __construct(private readonly Connection|PDO|MemoryPdo $connection)
    {
        $this->mutator = new QueryMutator($this);
    }

    public function getPdo(): PDO|MemoryPdo
    {
        if ($this->connection instanceof Connection) {
            return $this->connection->getPdo();
        }
        return $this->connection;
    }

    public function getDriverName(): string
    {
        $pdo = $this->getPdo();
        if ($pdo instanceof PDO) {
            try {
                $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
                if ($driver !== '') {
                    return $driver;
                }
            } catch (Throwable $e) {
                error_log('[query.builder] driver attribute lookup failed: ' . $e->getMessage());
            }
        }

        if ($this->connection instanceof Connection) {
            return $this->connection->isSqlite() ? 'sqlite' : 'mysql';
        }
        return 'sqlite';
    }

    public function get(QueryBuilder $builder): array
    {
        $sql = $builder->toSql();
        $pdo = $this->getPdo();
        $stmt = $pdo->prepare($sql);
        if ($stmt === false) {
            return [];
        }
        $stmt->execute($builder->getBindings());
        $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return is_array($res) ? $res : [];
    }

    public function first(QueryBuilder $builder): ?array
    {
        $builder->limit(1);
        $res = $this->get($builder);
        return $res[0] ?? null;
    }

    public function value(QueryBuilder $builder, string $column): mixed
    {
        $row = $builder->select($column)->first();
        if ($row === null) {
            return null;
        }
        return array_values($row)[0] ?? null;
    }

    public function pluck(QueryBuilder $builder, string $column, ?string $key = null): array
    {
        $rows = $this->get($builder);
        $results = [];
        foreach ($rows as $row) {
            $val = $row[$column] ?? null;
            if ($key !== null && isset($row[$key])) {
                $results[(string)$row[$key]] = $val;
            } else {
                $results[] = $val;
            }
        }
        return $results;
    }

    public function count(QueryBuilder $builder, string $column = '*'): int
    {
        $clone = clone $builder;
        $clone->clearSelect()->selectRaw("COUNT(" . SqlCompiler::escapeColumn($column) . ") AS aggregate");
        $clone->reorder();
        $clone->clearLimit();
        $row = $this->first($clone);
        return (int)($row['aggregate'] ?? 0);
    }

    public function countDistinct(QueryBuilder $builder, string $column): int
    {
        $clone = clone $builder;
        $clone->clearSelect()->selectRaw("COUNT(DISTINCT " . SqlCompiler::escapeColumn($column) . ") AS aggregate");
        $clone->reorder();
        $clone->clearLimit();
        $row = $this->first($clone);
        return (int)($row['aggregate'] ?? 0);
    }

    public function sum(QueryBuilder $builder, string $column): int|float
    {
        $clone = clone $builder;
        $clone->clearSelect()->selectRaw("SUM(" . SqlCompiler::escapeColumn($column) . ") AS aggregate");
        $clone->reorder();
        $clone->clearLimit();
        $row = $this->first($clone);
        return is_numeric($row['aggregate'] ?? null) ? $row['aggregate'] + 0 : 0;
    }

    public function avg(QueryBuilder $builder, string $column): int|float
    {
        $clone = clone $builder;
        $clone->clearSelect()->selectRaw("AVG(" . SqlCompiler::escapeColumn($column) . ") AS aggregate");
        $clone->reorder();
        $clone->clearLimit();
        $row = $this->first($clone);
        return is_numeric($row['aggregate'] ?? null) ? $row['aggregate'] + 0 : 0;
    }

    public function min(QueryBuilder $builder, string $column): mixed
    {
        $clone = clone $builder;
        $clone->clearSelect()->selectRaw("MIN(" . SqlCompiler::escapeColumn($column) . ") AS aggregate");
        $clone->reorder();
        $clone->clearLimit();
        $row = $this->first($clone);
        return $row['aggregate'] ?? null;
    }

    public function max(QueryBuilder $builder, string $column): mixed
    {
        $clone = clone $builder;
        $clone->clearSelect()->selectRaw("MAX(" . SqlCompiler::escapeColumn($column) . ") AS aggregate");
        $clone->reorder();
        $clone->clearLimit();
        $row = $this->first($clone);
        return $row['aggregate'] ?? null;
    }

    public function exists(QueryBuilder $builder): bool
    {
        $clone = clone $builder;
        $clone->clearSelect()->selectRaw('1');
        $clone->reorder();
        $clone->limit(1);
        return $this->first($clone) !== null;
    }

    public function paginate(QueryBuilder $builder, int $perPage = 15, int $page = 1): array
    {
        $page = max(1, $page);
        $total = $this->count($builder);
        $offset = ($page - 1) * $perPage;

        $results = (clone $builder)->limit($perPage)->offset($offset)->get();

        return [
            'results' => $results,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => max(1, (int)ceil($total / $perPage)),
        ];
    }

    public function insert(QueryBuilder $builder, array $values): bool
    {
        return $this->mutator->insert($builder, $values);
    }

    public function insertGetId(QueryBuilder $builder, array $values): int|string
    {
        return $this->mutator->insertGetId($builder, $values);
    }

    public function batchInsert(QueryBuilder $builder, array $rows): int
    {
        return $this->mutator->batchInsert($builder, $rows);
    }

    public function update(QueryBuilder $builder, array $values): int
    {
        return $this->mutator->update($builder, $values);
    }

    public function increment(QueryBuilder $builder, string $column, int|float $amount = 1, array $extra = []): int
    {
        return $this->mutator->increment($builder, $column, $amount, $extra);
    }

    public function decrement(QueryBuilder $builder, string $column, int|float $amount = 1, array $extra = []): int
    {
        return $this->mutator->decrement($builder, $column, $amount, $extra);
    }

    public function delete(QueryBuilder $builder): int
    {
        return $this->mutator->delete($builder);
    }

    public function upsert(QueryBuilder $builder, array $data, array $uniqueKeys, array $updateColumns = []): int
    {
        return $this->mutator->upsert($builder, $data, $uniqueKeys, $updateColumns);
    }
}
