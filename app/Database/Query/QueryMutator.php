<?php

declare(strict_types=1);

namespace App\Database\Query;

class QueryMutator
{
    public function __construct(private readonly QueryExecutor $executor)
    {
    }

    public function insert(QueryBuilder $builder, array $values): bool
    {
        if (empty($values)) {
            return false;
        }

        $cols = [];
        $placeholders = [];
        $params = [];

        foreach ($values as $col => $val) {
            $cols[] = SqlCompiler::escapeIdentifier((string)$col);
            $pName = $builder->nextParam('ins_' . preg_replace('/[^a-zA-Z0-9_]/', '_', (string)$col));
            $placeholders[] = ":{$pName}";
            $params[$pName] = is_bool($val) ? ($val ? 1 : 0) : $val;
        }

        $sql = 'INSERT INTO ' . SqlCompiler::escapeIdentifier($builder->getTable()) . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $stmt = $this->executor->getPdo()->prepare($sql);
        if ($stmt === false) {
            return false;
        }
        return $stmt->execute($params);
    }

    public function insertGetId(QueryBuilder $builder, array $values): int|string
    {
        $this->insert($builder, $values);
        $lastId = $this->executor->getPdo()->lastInsertId();
        return is_numeric($lastId) ? (int)$lastId : (string)$lastId;
    }

    public function batchInsert(QueryBuilder $builder, array $rows): int
    {
        if (empty($rows)) {
            return 0;
        }

        $firstRow = reset($rows);
        if (!is_array($firstRow) || empty($firstRow)) {
            return 0;
        }

        $cols = array_keys($firstRow);
        $escapedCols = array_map(fn ($c) => SqlCompiler::escapeIdentifier((string)$c), $cols);

        $rowPlaceholders = [];
        $params = [];

        foreach ($rows as $row) {
            $pList = [];
            foreach ($cols as $col) {
                $val = $row[$col] ?? null;
                $pName = $builder->nextParam('bi');
                $pList[] = ":{$pName}";
                $params[$pName] = is_bool($val) ? ($val ? 1 : 0) : $val;
            }
            $rowPlaceholders[] = '(' . implode(', ', $pList) . ')';
        }

        $sql = 'INSERT INTO ' . SqlCompiler::escapeIdentifier($builder->getTable()) . ' (' . implode(', ', $escapedCols) . ') VALUES ' . implode(', ', $rowPlaceholders);
        $stmt = $this->executor->getPdo()->prepare($sql);
        if ($stmt === false) {
            return 0;
        }
        $stmt->execute($params);
        return count($rows);
    }

    public function update(QueryBuilder $builder, array $values): int
    {
        if (empty($values)) {
            return 0;
        }

        $setParts = [];
        $params = [];
        foreach ($values as $col => $val) {
            if ($val instanceof Expression) {
                $setParts[] = SqlCompiler::escapeColumn((string)$col) . ' = ' . (string)$val;
            } else {
                $pName = $builder->nextParam('u_' . preg_replace('/[^a-zA-Z0-9_]/', '_', (string)$col));
                $setParts[] = SqlCompiler::escapeColumn((string)$col) . " = :{$pName}";
                $params[$pName] = is_bool($val) ? ($val ? 1 : 0) : $val;
            }
        }

        $bindings = $builder->getBindings();
        $whereSql = SqlCompiler::compileWheres($builder->getWheres(), $bindings);
        if (!empty($whereSql)) {
            $whereSql = ' WHERE ' . $whereSql;
        }

        $sql = 'UPDATE ' . SqlCompiler::escapeIdentifier($builder->getTable()) . ' SET ' . implode(', ', $setParts) . $whereSql;
        $stmt = $this->executor->getPdo()->prepare($sql);
        if ($stmt === false) {
            return 0;
        }

        $allParams = array_merge($params, $bindings);
        $stmt->execute($allParams);
        return $stmt->rowCount();
    }

    public function increment(QueryBuilder $builder, string $column, int|float $amount = 1, array $extra = []): int
    {
        $escaped = SqlCompiler::escapeColumn($column);
        $values = array_merge([$column => new Expression("{$escaped} + {$amount}")], $extra);
        return $this->update($builder, $values);
    }

    public function decrement(QueryBuilder $builder, string $column, int|float $amount = 1, array $extra = []): int
    {
        $escaped = SqlCompiler::escapeColumn($column);
        $values = array_merge([$column => new Expression("{$escaped} - {$amount}")], $extra);
        return $this->update($builder, $values);
    }

    public function delete(QueryBuilder $builder): int
    {
        $bindings = $builder->getBindings();
        $whereSql = SqlCompiler::compileWheres($builder->getWheres(), $bindings);
        if (!empty($whereSql)) {
            $whereSql = ' WHERE ' . $whereSql;
        }

        $sql = 'DELETE FROM ' . SqlCompiler::escapeIdentifier($builder->getTable()) . $whereSql;
        $stmt = $this->executor->getPdo()->prepare($sql);
        if ($stmt === false) {
            return 0;
        }
        $stmt->execute($bindings);
        return $stmt->rowCount();
    }

    public function upsert(QueryBuilder $builder, array $data, array $uniqueKeys, array $updateColumns = []): int
    {
        if (empty($data)) {
            return 0;
        }

        $driver = $this->executor->getDriverName();
        $cols = [];
        $placeholders = [];
        $params = [];

        foreach ($data as $col => $val) {
            $cols[] = SqlCompiler::escapeIdentifier((string)$col);
            $pName = $builder->nextParam('ups_' . preg_replace('/[^a-zA-Z0-9_]/', '_', (string)$col));
            $placeholders[] = ":{$pName}";
            $params[$pName] = is_bool($val) ? ($val ? 1 : 0) : $val;
        }

        if (empty($updateColumns)) {
            $updateColumns = array_diff(array_keys($data), $uniqueKeys);
        }

        $safeTable = SqlCompiler::escapeIdentifier($builder->getTable());
        $colsList = implode(', ', $cols);
        $placesList = implode(', ', $placeholders);

        if ($driver === 'sqlite') {
            $escapedKeys = implode(', ', array_map(fn ($k) => SqlCompiler::escapeIdentifier((string)$k), $uniqueKeys));
            if (!empty($updateColumns)) {
                $setParts = array_map(fn ($c) => SqlCompiler::escapeIdentifier((string)$c) . ' = excluded.' . SqlCompiler::escapeIdentifier((string)$c), $updateColumns);
                $sql = "INSERT INTO {$safeTable} ({$colsList}) VALUES ({$placesList}) ON CONFLICT({$escapedKeys}) DO UPDATE SET " . implode(', ', $setParts);
            } else {
                $sql = "INSERT INTO {$safeTable} ({$colsList}) VALUES ({$placesList}) ON CONFLICT({$escapedKeys}) DO NOTHING";
            }
        } else {
            if (!empty($updateColumns)) {
                $setParts = array_map(fn ($c) => SqlCompiler::escapeIdentifier((string)$c) . ' = VALUES(' . SqlCompiler::escapeIdentifier((string)$c) . ')', $updateColumns);
                $sql = "INSERT INTO {$safeTable} ({$colsList}) VALUES ({$placesList}) ON DUPLICATE KEY UPDATE " . implode(', ', $setParts);
            } else {
                $sql = "INSERT IGNORE INTO {$safeTable} ({$colsList}) VALUES ({$placesList})";
            }
        }

        $stmt = $this->executor->getPdo()->prepare($sql);
        if ($stmt === false) {
            return 0;
        }
        $stmt->execute($params);
        return $stmt->rowCount();
    }
}
