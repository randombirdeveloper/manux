<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\Query\QueryBuilder;
use App\Modules\Migration\Application\Port\DirectDatabaseWriterInterface;

final class DirectDatabaseWriter implements DirectDatabaseWriterInterface
{
    private ?Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection;
    }

    private function getConnection(): Connection
    {
        if ($this->connection === null) {
            $resolved = function_exists('app') && app()->has(Connection::class)
                ? app(Connection::class)
                : null;
            $this->connection = $resolved instanceof Connection ? $resolved : new Connection();
        }
        return $this->connection;
    }

    private function builder(string $table, ?string $alias = null): QueryBuilder
    {
        return (new QueryBuilder($this->getConnection()))->table($table, $alias);
    }

    public function insert(string $table, array $data): int|string
    {
        if (empty($data)) {
            return 0;
        }

        return $this->builder($table)->insertGetId($data);
    }

    public function insertBatch(string $table, array $rows): void
    {
        if (empty($rows)) {
            return;
        }

        $first = reset($rows);
        if (!is_array($first) || empty($first)) {
            return;
        }

        $chunks = array_chunk($rows, 100);
        foreach ($chunks as $chunk) {
            $this->builder($table)->batchInsert($chunk);
        }
    }

    public function update(string $table, array $data, string $where, array $params = []): int
    {
        if (empty($data)) {
            return 0;
        }

        $qb = $this->builder($table);
        $this->applyWhereString($qb, $where, $params);
        return $qb->update($data);
    }

    public function execute(string $sql, array $params = []): int
    {
        return 0;
    }

    public function deleteByIds(string $table, array $ids, string $idColumn = 'id'): int
    {
        $validIds = array_values(array_filter($ids, fn ($id) => is_numeric($id) || !empty($id)));
        if (empty($validIds)) {
            return 0;
        }

        $deleted = 0;
        $chunks = array_chunk($validIds, 500);
        foreach ($chunks as $chunk) {
            $deleted += $this->builder($table)->whereIn($idColumn, $chunk)->delete();
        }

        return $deleted;
    }

    public function updateByIds(string $table, array $data, array $ids, string $idColumn = 'id'): int
    {
        $validIds = array_values(array_filter($ids, fn ($id) => is_numeric($id) || !empty($id)));
        if (empty($validIds) || empty($data)) {
            return 0;
        }

        $updated = 0;
        $chunks = array_chunk($validIds, 500);
        foreach ($chunks as $chunk) {
            $updated += $this->builder($table)->whereIn($idColumn, $chunk)->update($data);
        }

        return $updated;
    }

    public function deleteWhere(string $table, string $where, array $params = []): int
    {
        $qb = $this->builder($table);
        $this->applyWhereString($qb, $where, $params);
        return $qb->delete();
    }

    public function queryRows(string $sql, array $params = []): array
    {
        return [];
    }

    public function queryValue(string $sql, array $params = []): mixed
    {
        return null;
    }

    public function countOrphanPosts(): int
    {
        try {
            return (int)$this->builder('posts', 'p')
                ->leftJoin('threads', 'p.thread_id', '=', 't.id', 't')
                ->whereNull('t.id')
                ->where('p.thread_id', '>', 0)
                ->count();
        } catch (\Throwable $e) {
            error_log('[migration] ' . $e->getMessage());
            return 0;
        }
    }

    public function countOrphanThreads(): int
    {
        try {
            return (int)$this->builder('threads', 't')
                ->leftJoin('categories', 't.category_id', '=', 'c.id', 'c')
                ->whereNull('c.id')
                ->where('t.category_id', '>', 0)
                ->count();
        } catch (\Throwable $e) {
            error_log('[migration] ' . $e->getMessage());
            return 0;
        }
    }

    public function beginTransaction(): void
    {
        $conn = $this->getConnection();
        if (!$conn->inTransaction()) {
            $conn->beginTransaction();
        }
    }

    public function commit(): void
    {
        $conn = $this->getConnection();
        if ($conn->inTransaction()) {
            $conn->commit();
        }
    }

    public function rollBack(): void
    {
        $conn = $this->getConnection();
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
    }

    private function applyWhereString(QueryBuilder $qb, string $where, array $params): void
    {
        $cleanWhere = trim($where);
        if ($cleanWhere === '') {
            throw new \InvalidArgumentException('Unsafe empty WHERE clause');
        }

        $clauses = preg_split('/\s+AND\s+/i', $cleanWhere) ?: [$cleanWhere];
        $paramIdx = 0;
        $applied = 0;

        foreach ($clauses as $clause) {
            $trimmed = trim($clause);
            if (preg_match('/^`?([a-zA-Z0-9_]+)`?\s*(=|!=|<>|<|>|<=|>=|LIKE)\s*\?$/i', $trimmed, $m) === 1) {
                $qb->where($m[1], $m[2], $params[$paramIdx++] ?? null);
                $applied++;
            } elseif (preg_match('/^`?([a-zA-Z0-9_]+)`?\s+IN\s*\(([^)]+)\)$/i', $trimmed, $m) === 1) {
                $vals = array_map(static fn (string $v): string => trim($v, " \t\n\r\0\x0B'\""), explode(',', $m[2]));
                $qb->whereIn($m[1], $vals);
                $applied++;
            } elseif (preg_match('/^`?([a-zA-Z0-9_]+)`?\s+IS\s+NULL$/i', $trimmed, $m) === 1) {
                $qb->whereNull($m[1]);
                $applied++;
            } elseif (preg_match('/^`?([a-zA-Z0-9_]+)`?\s+IS\s+NOT\s+NULL$/i', $trimmed, $m) === 1) {
                $qb->whereNotNull($m[1]);
                $applied++;
            }
        }

        if ($applied !== count($clauses)) {
            throw new \InvalidArgumentException('Unsupported WHERE clause: ' . $cleanWhere);
        }
    }
}
