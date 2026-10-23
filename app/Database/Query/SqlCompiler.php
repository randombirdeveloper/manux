<?php

declare(strict_types=1);

namespace App\Database\Query;

use RuntimeException;

class SqlCompiler
{
    public static function escapeIdentifier(string $id): string
    {
        $clean = trim($id, '`"\' ');
        if (preg_match('/^[a-zA-Z0-9_]+$/', $clean) === 1) {
            return "`{$clean}`";
        }
        throw new \InvalidArgumentException("Invalid SQL identifier: {$id}");
    }

    public static function escapeTableWithAlias(string $table): string
    {
        if (preg_match('/^([a-zA-Z0-9_]+)(?:\s+(?:as\s+)?([a-zA-Z0-9_]+))?$/i', trim($table), $matches)) {
            $t = "`{$matches[1]}`";
            if (!empty($matches[2])) {
                $t .= " AS `{$matches[2]}`";
            }
            return $t;
        }
        throw new \InvalidArgumentException("Invalid SQL table identifier: {$table}");
    }

    public static function escapeColumn(string $col): string
    {
        $col = trim($col);
        if ($col === '*') {
            return '*';
        }

        if (preg_match('/[;\'"\\\\]|--|\/\*|\*\/|\b(?:union|select|insert|update|delete|drop|alter|sleep|benchmark)\b/i', $col) === 1) {
            throw new \InvalidArgumentException("Invalid SQL column expression: {$col}");
        }

        if (preg_match('/^(.+?)\s+AS\s+([a-zA-Z0-9_]+)$/i', $col, $aliasMatches) === 1) {
            return self::escapeColumn(trim($aliasMatches[1])) . ' AS ' . self::escapeIdentifier($aliasMatches[2]);
        }

        if (preg_match('/^(COUNT|SUM|AVG|MIN|MAX|COALESCE|LOWER|UPPER)\s*\(\s*(DISTINCT\s+)?([a-zA-Z0-9_.*,\s`]+)\s*\)$/i', $col) === 1) {
            return $col;
        }

        if (str_contains($col, '.')) {
            $parts = explode('.', $col, 2);
            $prefix = self::escapeIdentifier($parts[0]);
            $field = $parts[1] === '*' ? '*' : self::escapeIdentifier($parts[1]);
            return "{$prefix}.{$field}";
        }

        return self::escapeIdentifier($col);
    }

    public static function compileSelect(QueryBuilder $builder, array &$bindings): string
    {
        $table = $builder->getTable();
        if (empty($table)) {
            throw new RuntimeException('Table must be specified for query');
        }

        $select = $builder->isDistinct() ? 'SELECT DISTINCT ' : 'SELECT ';
        $cols = [];
        foreach ($builder->getColumns() as $col) {
            if ($col instanceof Expression) {
                $cols[] = (string)$col;
            } elseif (is_array($col) && isset($col['raw'])) {
                $cols[] = $col['raw'];
            } else {
                $cols[] = self::escapeColumn((string)$col);
            }
        }
        $select .= implode(', ', $cols);

        $from = ' FROM ' . self::escapeIdentifier($table);
        if ($builder->getTableAlias() !== null) {
            $from .= ' AS ' . self::escapeIdentifier($builder->getTableAlias());
        }

        $joins = '';
        foreach ($builder->getJoins() as $j) {
            if ($j instanceof JoinClause) {
                $table = $j->getTable();
                if (str_starts_with(trim($table), '(')) {
                    $tbl = trim($table);
                    if ($j->getAlias() !== null) {
                        $tbl .= ' AS ' . self::escapeIdentifier($j->getAlias());
                    }
                } else {
                    $tbl = self::escapeTableWithAlias($table);
                    if ($j->getAlias() !== null) {
                        $tbl = self::escapeIdentifier($table) . ' AS ' . self::escapeIdentifier($j->getAlias());
                    }
                }
                $onParts = [];
                foreach ($j->getClauses() as $idx => $clause) {
                    $prefix = $idx === 0 ? '' : $clause['boolean'] . ' ';
                    if ($clause['type'] === 'on') {
                        $onParts[] = $prefix . self::escapeColumn($clause['first']) . ' ' . $clause['operator'] . ' ' . self::escapeColumn($clause['second']);
                    } elseif ($clause['type'] === 'where') {
                        $onParts[] = $prefix . self::escapeColumn($clause['column']) . ' ' . $clause['operator'] . ' :' . $clause['param'];
                    } elseif ($clause['type'] === 'null') {
                        $not = $clause['not'] ? 'NOT NULL' : 'NULL';
                        $onParts[] = $prefix . self::escapeColumn($clause['column']) . ' IS ' . $not;
                    } elseif ($clause['type'] === 'raw') {
                        $onParts[] = $prefix . '(' . $clause['sql'] . ')';
                    }
                }
                $joins .= ' ' . $j->getType() . ' JOIN ' . $tbl . (!empty($onParts) ? ' ON ' . implode(' ', $onParts) : '');
            } else {
                $table = $j['table'];
                if (str_starts_with(trim($table), '(')) {
                    $tbl = trim($table);
                    if (!empty($j['alias'])) {
                        $tbl .= ' AS ' . self::escapeIdentifier($j['alias']);
                    }
                } else {
                    $tbl = self::escapeTableWithAlias($table);
                    if (!empty($j['alias'])) {
                        $tbl = self::escapeIdentifier($table) . ' AS ' . self::escapeIdentifier($j['alias']);
                    }
                }
                $joins .= ' ' . $j['type'] . ' JOIN ' . $tbl . ' ON ' . self::escapeColumn($j['first']) . ' ' . $j['operator'] . ' ' . self::escapeColumn($j['second']);
            }
        }

        $wheres = self::compileWheres($builder->getWheres(), $bindings);
        $whereSql = !empty($wheres) ? ' WHERE ' . $wheres : '';

        $groups = '';
        $groupList = $builder->getGroups();
        if (!empty($groupList)) {
            $escapedGroups = array_map(fn ($g) => self::escapeColumn($g), $groupList);
            $groups = ' GROUP BY ' . implode(', ', $escapedGroups);
        }

        $havings = '';
        $havingList = $builder->getHavings();
        if (!empty($havingList)) {
            $hParts = [];
            foreach ($havingList as $idx => $h) {
                $prefix = $idx === 0 ? '' : $h['boolean'] . ' ';
                $hParts[] = $prefix . self::escapeColumn($h['column']) . ' ' . $h['operator'] . ' :' . $h['param'];
            }
            $havings = ' HAVING ' . implode(' ', $hParts);
        }

        $orders = '';
        $orderList = $builder->getOrders();
        if (!empty($orderList)) {
            $oParts = [];
            foreach ($orderList as $o) {
                if (isset($o['raw'])) {
                    $oParts[] = $o['raw'];
                } else {
                    $oParts[] = self::escapeColumn($o['column']) . ' ' . $o['direction'];
                }
            }
            $orders = ' ORDER BY ' . implode(', ', $oParts);
        }

        $limit = '';
        $limitVal = $builder->getLimit();
        if ($limitVal !== null) {
            $limit = ' LIMIT ' . $limitVal;
            $offsetVal = $builder->getOffset();
            if ($offsetVal !== null) {
                $limit .= ' OFFSET ' . $offsetVal;
            }
        }

        $lock = '';
        if ($builder->getLock() !== null && $builder->getExecutor()->getDriverName() !== 'sqlite') {
            $lock = $builder->getLock() === 'shared' ? ' LOCK IN SHARE MODE' : ' FOR UPDATE';
        }

        return $select . $from . $joins . $whereSql . $groups . $havings . $orders . $limit . $lock;
    }

    public static function compileWheres(array $wheres, array &$bindings): string
    {
        if (empty($wheres)) {
            return '';
        }

        $parts = [];
        foreach ($wheres as $idx => $w) {
            $prefix = $idx === 0 ? '' : $w['boolean'] . ' ';

            if ($w['type'] === 'basic') {
                $parts[] = $prefix . self::escapeColumn($w['column']) . ' ' . $w['operator'] . ' :' . $w['param'];
            } elseif ($w['type'] === 'column') {
                $parts[] = $prefix . self::escapeColumn($w['first']) . ' ' . $w['operator'] . ' ' . self::escapeColumn($w['second']);
            } elseif ($w['type'] === 'in') {
                $op = $w['not'] ? 'NOT IN' : 'IN';
                $parts[] = $prefix . self::escapeColumn($w['column']) . " {$op} (" . $w['placeholders'] . ')';
            } elseif ($w['type'] === 'null') {
                $op = $w['not'] ? 'IS NOT NULL' : 'IS NULL';
                $parts[] = $prefix . self::escapeColumn($w['column']) . " {$op}";
            } elseif ($w['type'] === 'between') {
                $parts[] = $prefix . self::escapeColumn($w['column']) . ' BETWEEN :' . $w['p1'] . ' AND :' . $w['p2'];
            } elseif ($w['type'] === 'exists') {
                $op = $w['not'] ? 'NOT EXISTS' : 'EXISTS';
                $parts[] = $prefix . "{$op} (" . $w['sql'] . ')';
            } elseif ($w['type'] === 'raw') {
                $parts[] = $prefix . '(' . $w['sql'] . ')';
            } elseif ($w['type'] === 'nested') {
                $nestedSql = self::compileWheres($w['query']->getWheres(), $bindings);
                if (!empty($nestedSql)) {
                    $parts[] = $prefix . '(' . $nestedSql . ')';
                    foreach ($w['query']->getBindings() as $k => $v) {
                        $bindings[$k] = $v;
                    }
                }
            }
        }

        return implode(' ', $parts);
    }
}
