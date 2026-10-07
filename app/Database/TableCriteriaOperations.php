<?php

declare(strict_types=1);

namespace App\Database;

use App\Security\SqlInjectionGuard;
use PDO;

final class TableCriteriaOperations
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function findOne(string $table, array $criteria = []): ?array
    {
        SqlInjectionGuard::inspect($criteria);
        $safeTable = SqlInjectionGuard::escapeIdentifier($table);
        $pdo = $this->connection->getPdo();

        $params = [];
        $whereParts = [];
        $counter = 0;

        foreach ($criteria as $col => $val) {
            $safeCol = SqlInjectionGuard::escapeIdentifier((string)$col);
            $pName = 'tc_' . $safeCol . '_' . $counter++;
            $whereParts[] = "`{$safeCol}` = :{$pName}";
            $params[$pName] = is_bool($val) ? ($val ? 1 : 0) : $val;
        }

        $whereSql = !empty($whereParts) ? ' WHERE ' . implode(' AND ', $whereParts) : '';
        $sql = "SELECT * FROM `{$safeTable}`{$whereSql} LIMIT 1";

        $stmt = $pdo->prepare($sql);
        if ($stmt === false) {
            return null;
        }

        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $row = $rows[0] ?? null;
        return is_array($row) ? $row : null;
    }

    public function find(string $table, array $criteria = [], array $orderBy = [], ?int $limit = null, ?int $offset = null): array
    {
        SqlInjectionGuard::inspect($criteria);
        SqlInjectionGuard::inspect($orderBy);
        $safeTable = SqlInjectionGuard::escapeIdentifier($table);
        $pdo = $this->connection->getPdo();

        $params = [];
        $whereParts = [];
        $counter = 0;

        foreach ($criteria as $col => $val) {
            if ($col === '$fulltext' && is_array($val) && isset($val['fields'], $val['query'])) {
                $safeCols = implode(', ', array_map(fn ($f) => '`' . SqlInjectionGuard::escapeIdentifier((string)$f) . '`', (array)$val['fields']));
                $pName = 'tf_ft_' . $counter++;
                $whereParts[] = "MATCH ({$safeCols}) AGAINST (:{$pName} IN BOOLEAN MODE)";
                $params[$pName] = (string)$val['query'];
                continue;
            }

            if ($col === '$or' && is_array($val)) {
                $orParts = [];
                foreach ($val as $orCrit) {
                    if (is_array($orCrit)) {
                        foreach ($orCrit as $oCol => $oVal) {
                            $safeOCol = SqlInjectionGuard::escapeIdentifier((string)$oCol);
                            if (is_array($oVal) && count($oVal) === 2 && array_is_list($oVal)) {
                                $op = strtoupper(trim((string)$oVal[0]));
                                $pName = 'tf_' . $safeOCol . '_' . $counter++;
                                $orParts[] = "`{$safeOCol}` {$op} :{$pName}";
                                $params[$pName] = $oVal[1];
                            } else {
                                $pName = 'tf_' . $safeOCol . '_' . $counter++;
                                $orParts[] = "`{$safeOCol}` = :{$pName}";
                                $params[$pName] = $oVal;
                            }
                        }
                    }
                }
                if (!empty($orParts)) {
                    $whereParts[] = '(' . implode(' OR ', $orParts) . ')';
                }
                continue;
            }

            $safeCol = SqlInjectionGuard::escapeIdentifier((string)$col);
            if (is_array($val) && count($val) === 2 && array_is_list($val)) {
                $op = strtoupper(trim((string)$val[0]));
                $pName = 'tf_' . $safeCol . '_' . $counter++;
                $whereParts[] = "`{$safeCol}` {$op} :{$pName}";
                $params[$pName] = $val[1];
                continue;
            }

            $pName = 'tf_' . $safeCol . '_' . $counter++;
            $whereParts[] = "`{$safeCol}` = :{$pName}";
            $params[$pName] = is_bool($val) ? ($val ? 1 : 0) : $val;
        }

        $whereSql = !empty($whereParts) ? ' WHERE ' . implode(' AND ', $whereParts) : '';
        $orderSql = '';
        if (!empty($orderBy)) {
            $orderClauses = [];
            foreach ($orderBy as $oCol => $oDir) {
                $safeOCol = SqlInjectionGuard::escapeIdentifier((string)$oCol);
                $dir = strtoupper(trim((string)$oDir)) === 'ASC' ? 'ASC' : 'DESC';
                $orderClauses[] = "`{$safeOCol}` {$dir}";
            }
            $orderSql = ' ORDER BY ' . implode(', ', $orderClauses);
        }

        $limitSql = '';
        if ($limit !== null) {
            $limitSql = " LIMIT {$limit}";
            if ($offset !== null && $offset > 0) {
                $limitSql .= " OFFSET {$offset}";
            }
        }

        $sql = "SELECT * FROM `{$safeTable}`{$whereSql}{$orderSql}{$limitSql}";
        $stmt = $pdo->prepare($sql);
        if ($stmt === false) {
            return [];
        }

        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function delete(string $table, array $criteria = []): int
    {
        SqlInjectionGuard::inspect($criteria);
        $safeTable = SqlInjectionGuard::escapeIdentifier($table);
        $pdo = $this->connection->getPdo();

        $params = [];
        $whereParts = [];
        $counter = 0;

        foreach ($criteria as $col => $val) {
            $safeCol = SqlInjectionGuard::escapeIdentifier((string)$col);

            if ($val === null) {
                $whereParts[] = "`{$safeCol}` IS NULL";
                continue;
            }

            if (is_array($val) && isset($val['operator'])) {
                $op = strtoupper(trim((string)$val['operator']));
                if ($op === 'IS NULL') {
                    $whereParts[] = "`{$safeCol}` IS NULL";
                    continue;
                }
                if ($op === 'IS NOT NULL') {
                    $whereParts[] = "`{$safeCol}` IS NOT NULL";
                    continue;
                }
                if (in_array($op, ['=', '!=', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE'], true)) {
                    $pName = 'td_' . $safeCol . '_' . $counter++;
                    $whereParts[] = "`{$safeCol}` {$op} :{$pName}";
                    $params[$pName] = $val['value'] ?? null;
                    continue;
                }
            }

            if (is_array($val) && count($val) === 2 && array_is_list($val) && is_string($val[0])) {
                $op = strtoupper(trim($val[0]));
                if (in_array($op, ['=', '!=', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE'], true)) {
                    $pName = 'td_' . $safeCol . '_' . $counter++;
                    $whereParts[] = "`{$safeCol}` {$op} :{$pName}";
                    $params[$pName] = $val[1];
                    continue;
                }
            }

            $pName = 'td_' . $safeCol . '_' . $counter++;
            $whereParts[] = "`{$safeCol}` = :{$pName}";
            $params[$pName] = is_bool($val) ? ($val ? 1 : 0) : $val;
        }

        $whereSql = !empty($whereParts) ? ' WHERE ' . implode(' AND ', $whereParts) : '';
        $sql = "DELETE FROM `{$safeTable}`{$whereSql}";

        $stmt = $pdo->prepare($sql);
        if ($stmt === false) {
            return 0;
        }

        $stmt->execute($params);
        return (int)$stmt->rowCount();
    }
}
