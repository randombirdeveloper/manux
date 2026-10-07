<?php

declare(strict_types=1);

namespace App\Database\Memory;

use App\Database\MemoryPdo;
use App\Database\MemoryPdoStatement;

class MemorySelectStatement extends MemoryPdoStatement
{
    private MemoryPdo $pdo;
    private string $tableName;
    private string $sql;

    public function __construct(MemoryPdo $pdo, string $tableName, string $sql, ?string $selectedCol = null)
    {
        parent::__construct([], 0, $selectedCol);
        $this->pdo = $pdo;
        $this->tableName = $tableName;
        $this->sql = $sql;
    }

    public function execute(array $params = []): bool
    {
        $rows = $this->pdo->getRows($this->tableName);
        $filtered = [];

        $testParam = function (string $paramKey, mixed $val, array $row): bool {
            if (str_starts_with($paramKey, '_')) {
                return true;
            }

            $col = ltrim($paramKey, ':');
            if (str_starts_with($col, 'p_')) {
                $candidate = preg_replace('/_\d+$/', '', substr($col, 2));
                if (is_string($candidate) && array_key_exists($candidate, $row)) {
                    $col = $candidate;
                }
            }

            if (array_key_exists($col, $row)) {
                $rowVal = (string)$row[$col];
                if (is_array($val) && isset($val['operator'], $val['value'])) {
                    $target = (string)$val['value'];
                    return match ($val['operator']) {
                        '>=' => $rowVal >= $target,
                        '<=' => $rowVal <= $target,
                        '>' => $rowVal > $target,
                        '<' => $rowVal < $target,
                        '!=' => $rowVal !== $target,
                        default => $rowVal === $target,
                    };
                } elseif (is_array($val)) {
                    $strValArray = array_map(static fn (mixed $v): string => (string)$v, $val);
                    return in_array($rowVal, $strValArray, true);
                } else {
                    $valStr = (string)$val;
                    if (str_contains($this->sql, ' LIKE ') || str_contains($this->sql, ' like ')) {
                        $cleanVal = trim($valStr, '%');
                        return $rowVal === $valStr || ($cleanVal !== '' && str_contains(strtolower($rowVal), strtolower($cleanVal)));
                    }
                    return $rowVal === $valStr;
                }
            } else {
                $cleanVal = is_string($val) ? trim($val, '%') : '';
                if ($cleanVal === '') {
                    return true;
                }
                foreach ($row as $colVal) {
                    if (is_string($colVal) && str_contains(strtolower($colVal), strtolower($cleanVal))) {
                        return true;
                    }
                }
                return false;
            }
        };

        $orGroups = [];
        if (preg_match_all('/\(((?:[^()]|(?R))*)\)/', $this->sql, $matches)) {
            foreach ($matches[1] as $groupSql) {
                if (str_contains($groupSql, ' OR ') && str_contains($groupSql, ':')) {
                    if (preg_match_all('/:([a-zA-Z0-9_]+)/', $groupSql, $pMatches)) {
                        $orGroups[] = array_unique($pMatches[1]);
                    }
                }
            }
        }
        if (empty($orGroups) && str_contains($this->sql, ' OR ') && str_contains($this->sql, ':')) {
            if (preg_match_all('/:([a-zA-Z0-9_]+)/', $this->sql, $pMatches)) {
                $orGroups[] = array_unique($pMatches[1]);
            }
        }

        $allOrParamKeys = [];
        foreach ($orGroups as $grp) {
            foreach ($grp as $k) {
                $allOrParamKeys[$k] = true;
            }
        }

        foreach ($rows as $row) {
            if (str_contains($this->sql, 'deleted_at IS NULL') && !empty($row['deleted_at'])) {
                continue;
            }

            $orFailed = false;
            foreach ($orGroups as $groupParamNames) {
                $groupMatched = false;
                foreach ($groupParamNames as $pName) {
                    $val = $params[$pName] ?? ($params[':' . $pName] ?? null);
                    if ($val !== null && $testParam($pName, $val, $row)) {
                        $groupMatched = true;
                        break;
                    }
                }
                if (!$groupMatched) {
                    $orFailed = true;
                    break;
                }
            }
            if ($orFailed) {
                continue;
            }

            $andFailed = false;
            foreach ($params as $paramKey => $val) {
                $cleanKey = ltrim((string)$paramKey, ':');
                if (isset($allOrParamKeys[$cleanKey])) {
                    continue;
                }
                if (!$testParam((string)$paramKey, $val, $row)) {
                    $andFailed = true;
                    break;
                }
            }
            if ($andFailed) {
                continue;
            }

            $filtered[] = $row;
        }

        if (str_contains($this->sql, 'MAX(batch)')) {
            $maxBatch = 0;
            foreach ($rows as $r) {
                if (isset($r['batch']) && (int)$r['batch'] > $maxBatch) {
                    $maxBatch = (int)$r['batch'];
                }
            }
            $filtered = [['MAX(batch)' => $maxBatch]];
        }

        if (preg_match('/SUM\((?:COALESCE\()?([a-zA-Z0-9_]+)/i', $this->sql, $sumMatch)) {
            $sumCol = $sumMatch[1];
            $sumVal = 0;
            foreach ($filtered as $r) {
                $sumVal += (float)($r[$sumCol] ?? 0);
            }
            $filtered = [['aggregate_sum' => $sumVal, 'COALESCE' => $sumVal, 'SUM' => $sumVal]];
        }

        if (str_contains($this->sql, 'COUNT(*)')) {
            $filtered = [['COUNT(*)' => count($filtered)]];
        }

        if (preg_match('/ORDER BY\s+([a-zA-Z0-9_]+)(?:\s+(ASC|DESC))?/i', $this->sql, $orderMatch)) {
            $orderCol = $orderMatch[1];
            $orderDir = strtoupper($orderMatch[2] ?? 'ASC');
            usort($filtered, function ($a, $b) use ($orderCol, $orderDir) {
                $valA = $a[$orderCol] ?? null;
                $valB = $b[$orderCol] ?? null;
                if ($valA == $valB) {
                    return 0;
                }
                $res = ($valA < $valB) ? -1 : 1;
                return $orderDir === 'DESC' ? -$res : $res;
            });
        }

        $limit = null;
        $offset = 0;
        if (preg_match('/LIMIT\s+(\d+)(?:\s+OFFSET\s+(\d+))?/i', $this->sql, $limMatch)) {
            $limit = (int)$limMatch[1];
            if (isset($limMatch[2])) {
                $offset = (int)$limMatch[2];
            }
        } elseif (preg_match('/OFFSET\s+(\d+)/i', $this->sql, $offMatch)) {
            $offset = (int)$offMatch[1];
        }

        if ($limit !== null || $offset > 0) {
            $filtered = array_slice($filtered, $offset, $limit);
        }

        $this->setResults($filtered);

        return true;
    }
}
