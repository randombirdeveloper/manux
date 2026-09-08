<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

class MemoryPdo
{
    private array $tables = [];
    private int $lastInsertId = 0;
    private bool $inTransaction = false;
    private string $storageFile;

    public function __construct(?string $storageFile = null)
    {
        if ($storageFile === ':memory:') {
            $this->storageFile = ':memory:';
        } else {
            $this->storageFile = $storageFile ?? __DIR__ . '/../../storage/memory_db.json';
            $this->loadFromDisk();
        }
    }

    private function loadFromDisk(): void
    {
        if ($this->storageFile === ':memory:') {
            return;
        }
        if (file_exists($this->storageFile)) {
            $json = @file_get_contents($this->storageFile);
            if ($json) {
                $data = @json_decode($json, true);
                if (is_array($data)) {
                    $this->tables = $data['tables'] ?? [];
                    $this->lastInsertId = (int)($data['lastInsertId'] ?? 0);
                }
            }
        }
    }

    private function saveToDisk(): void
    {
        if ($this->storageFile === ':memory:') {
            return;
        }
        $dir = dirname($this->storageFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        @file_put_contents($this->storageFile, json_encode([
            'tables' => $this->tables,
            'lastInsertId' => $this->lastInsertId,
        ], JSON_PRETTY_PRINT));
    }

    public function getAttribute(int $attribute): mixed
    {
        if ($attribute === PDO::ATTR_DRIVER_NAME) {
            return 'sqlite';
        }
        return null;
    }

    public function quote(string $string, int $type = PDO::PARAM_STR): string
    {
        return "'" . addslashes($string) . "'";
    }

    public function exec(string $statement): int
    {
        if (preg_match('/CREATE TABLE IF NOT EXISTS ([a-zA-Z0-9_]+)/i', $statement, $m)) {
            $tableName = $m[1];
            if (!isset($this->tables[$tableName])) {
                $this->tables[$tableName] = [];
                $this->saveToDisk();
            }
            return 0;
        }

        if (preg_match('/DROP TABLE IF EXISTS ([a-zA-Z0-9_]+)/i', $statement, $m)) {
            unset($this->tables[$m[1]]);
            $this->saveToDisk();
            return 0;
        }

        return 0;
    }

    public function prepare(string $statement): MemoryPdoStatement
    {
        if (str_contains($statement, 'GET_LOCK') || str_contains($statement, 'RELEASE_LOCK')) {
            return new MemoryPdoStatement([['acquired' => 1, 'released' => 1]]);
        }

        if (preg_match('/INSERT INTO ([a-zA-Z0-9_]+)\s*\(([^)]+)\)\s*VALUES\s*\(([^)]+)\)/i', $statement, $m)) {
            $tableName = $m[1];
            $cols = array_map('trim', explode(',', $m[2]));

            return new class($this, $tableName, $cols) extends MemoryPdoStatement {
                private MemoryPdo $pdo;
                private string $tableName;
                private array $cols;

                public function __construct(MemoryPdo $pdo, string $tableName, array $cols)
                {
                    parent::__construct([], 1);
                    $this->pdo = $pdo;
                    $this->tableName = $tableName;
                    $this->cols = $cols;
                }

                public function execute(array $params = []): bool
                {
                    $row = [];
                    $id = $this->pdo->incrementLastInsertId();
                    $row['id'] = $id;

                    foreach ($this->cols as $col) {
                        $paramKey = $col;
                        $val = $params[$paramKey] ?? null;
                        $row[$col] = $val;
                    }

                    $this->pdo->addRow($this->tableName, $row);
                    return true;
                }
            };
        }

        if (preg_match('/SELECT\s+(.+?)\s+FROM\s+([a-zA-Z0-9_]+)/i', $statement, $m)) {
            $selectedColRaw = trim($m[1]);
            $tableName = $m[2];
            $selectedCol = preg_match('/^[a-zA-Z0-9_]+$/', $selectedColRaw) ? $selectedColRaw : null;

            return new class($this, $tableName, $statement, $selectedCol) extends MemoryPdoStatement {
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
                                $cleanVal = trim($valStr, '%');
                                return $rowVal === $valStr || ($cleanVal !== '' && str_contains(strtolower($rowVal), strtolower($cleanVal)));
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

                    $ref = new \ReflectionClass(MemoryPdoStatement::class);
                    $resProp = $ref->getProperty('results');
                    $resProp->setValue($this, $filtered);

                    return true;
                }
            };
        }

        if (preg_match('/UPDATE ([a-zA-Z0-9_]+) SET/i', $statement, $m)) {
            $tableName = $m[1];

            return new class($this, $tableName, $statement) extends MemoryPdoStatement {
                private MemoryPdo $pdo;
                private string $tableName;
                private string $sql;

                public function __construct(MemoryPdo $pdo, string $tableName, string $sql)
                {
                    parent::__construct([], 1);
                    $this->pdo = $pdo;
                    $this->tableName = $tableName;
                    $this->sql = $sql;
                }

                public function execute(array $params = []): bool
                {
                    $whereCol = null;
                    if (preg_match('/WHERE\s+([a-zA-Z0-9_]+)\s*=\s*:_?id/i', $this->sql, $wm)) {
                        $whereCol = $wm[1];
                    }

                    $id = $params['_id'] ?? $params['id'] ?? $params[':id'] ?? null;
                    $userId = $params['user_id'] ?? $params[':user_id'] ?? null;
                    $threadId = $params['thread_id'] ?? $params[':thread_id'] ?? null;
                    $page = $params['page_identifier'] ?? $params[':page_identifier'] ?? $params['page'] ?? $params[':page'] ?? null;

                    $rows = $this->pdo->getRows($this->tableName);
                    $affected = 0;
                    foreach ($rows as $idx => $r) {
                        $match = false;
                        if ($whereCol !== null && $id !== null && isset($r[$whereCol]) && (string)$r[$whereCol] === (string)$id) {
                            $match = true;
                        } elseif ($id !== null && isset($r['id']) && (string)$r['id'] === (string)$id) {
                            $match = true;
                        } elseif ($userId !== null && isset($r['user_id']) && (string)$r['user_id'] === (string)$userId) {
                            $match = true;
                        } elseif ($threadId !== null && isset($r['thread_id']) && (string)$r['thread_id'] === (string)$threadId) {
                            $match = true;
                        } elseif ($page !== null && isset($r['page_identifier']) && (string)$r['page_identifier'] === (string)$page) {
                            $match = true;
                        } else {
                            $criteriaMatch = true;
                            $hasCriteria = false;
                            foreach ($params as $k => $v) {
                                $cleanK = ltrim((string)$k, ':');
                                if (str_starts_with($cleanK, 'p_')) {
                                    $hasCriteria = true;
                                    $col = preg_replace('/_\d+$/', '', substr($cleanK, 2));
                                    if (!isset($r[$col]) || (string)$r[$col] !== (string)$v) {
                                        $criteriaMatch = false;
                                        break;
                                    }
                                }
                            }
                            if ($hasCriteria && $criteriaMatch) {
                                $match = true;
                            }
                        }

                        if ($match) {
                            $affected++;
                            foreach ($params as $k => $v) {
                                $cleanK = ltrim((string)$k, ':');
                                if (str_starts_with($cleanK, 'uv_')) {
                                    $setCol = preg_replace('/_\d+$/', '', substr($cleanK, 3));
                                    $rows[$idx][$setCol] = $v;
                                } elseif (!str_starts_with($cleanK, '_') && !str_starts_with($cleanK, 'p_') && !str_starts_with($cleanK, 'soft_now_')) {
                                    $rows[$idx][$cleanK] = $v;
                                } elseif (str_starts_with($cleanK, 'soft_now_') || str_contains($this->sql, 'deleted_at = :soft_now_')) {
                                    $rows[$idx]['deleted_at'] = $v;
                                }
                            }
                        }
                    }
                    $this->pdo->setRows($this->tableName, $rows);
                    $this->setAffectedRows($affected);
                    return true;
                }
            };
        }

        if (preg_match('/DELETE FROM ([a-zA-Z0-9_]+)/i', $statement, $m)) {
            $tableName = $m[1];

            return new class($this, $tableName) extends MemoryPdoStatement {
                private MemoryPdo $pdo;
                private string $tableName;

                public function __construct(MemoryPdo $pdo, string $tableName)
                {
                    parent::__construct([], 1);
                    $this->pdo = $pdo;
                    $this->tableName = $tableName;
                }

                public function execute(array $params = []): bool
                {
                    $rows = $this->pdo->getRows($this->tableName);
                    if (empty($params)) {
                        $count = count($rows);
                        $this->pdo->setRows($this->tableName, []);
                        $this->setAffectedRows($count);
                        return true;
                    }
                    $deleted = 0;
                    $filtered = array_values(array_filter($rows, function ($r) use ($params, &$deleted) {
                        $matchesAll = true;
                        foreach ($params as $k => $v) {
                            $field = ltrim((string)$k, ':');
                            if (str_starts_with($field, 'p_')) {
                                $field = preg_replace('/_\d+$/', '', substr($field, 2));
                            }
                            if (!isset($r[$field]) || (string)$r[$field] !== (string)$v) {
                                $matchesAll = false;
                                break;
                            }
                        }
                        if ($matchesAll) {
                            $deleted++;
                            return false;
                        }
                        return true;
                    }));
                    $this->pdo->setRows($this->tableName, $filtered);
                    $this->setAffectedRows($deleted);
                    return true;
                }
            };
        }

        return new MemoryPdoStatement();
    }

    public function query(string $statement): MemoryPdoStatement
    {
        $stmt = $this->prepare($statement);
        $stmt->execute();
        return $stmt;
    }

    public function beginTransaction(): bool { $this->inTransaction = true; return true; }
    public function commit(): bool { $this->inTransaction = false; return true; }
    public function rollBack(): bool { $this->inTransaction = false; return true; }
    public function inTransaction(): bool { return $this->inTransaction; }
    public function lastInsertId(): string { return (string)$this->lastInsertId; }

    public function incrementLastInsertId(): int
    {
        $this->lastInsertId++;
        $this->saveToDisk();
        return $this->lastInsertId;
    }

    public function addRow(string $table, array $row): void
    {
        $this->tables[$table][] = $row;
        $this->saveToDisk();
    }

    public function getRows(string $table): array
    {
        return $this->tables[$table] ?? [];
    }

    public function setRows(string $table, array $rows): void
    {
        $this->tables[$table] = $rows;
        $this->saveToDisk();
    }
}
