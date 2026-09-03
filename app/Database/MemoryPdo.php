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

                    foreach ($rows as $row) {
                        $match = true;

                        if (str_contains($this->sql, 'deleted_at IS NULL') && !empty($row['deleted_at'])) {
                            $match = false;
                        }

                        foreach ($params as $paramKey => $val) {
                            if (str_starts_with($paramKey, '_')) {
                                continue;
                            }

                            $col = ltrim($paramKey, ':');
                            if (str_starts_with($col, 'p_')) {
                                $candidate = substr($col, 2);
                                if (array_key_exists($candidate, $row)) {
                                    $col = $candidate;
                                }
                            }

                            if (array_key_exists($col, $row)) {
                                $rowVal = (string)$row[$col];
                                if (is_array($val) && isset($val['operator'], $val['value'])) {
                                    $target = (string)$val['value'];
                                    $matchedOp = match ($val['operator']) {
                                        '>=' => $rowVal >= $target,
                                        '<=' => $rowVal <= $target,
                                        '>' => $rowVal > $target,
                                        '<' => $rowVal < $target,
                                        '!=' => $rowVal !== $target,
                                        default => $rowVal === $target,
                                    };
                                    if (!$matchedOp) {
                                        $match = false;
                                        break;
                                    }
                                } elseif (is_array($val)) {
                                    $strValArray = array_map(static fn (mixed $v): string => (string)$v, $val);
                                    if (!in_array($rowVal, $strValArray, true)) {
                                        $match = false;
                                        break;
                                    }
                                } else {
                                    $valStr = (string)$val;
                                    $cleanVal = trim($valStr, '%');
                                    if ($rowVal !== $valStr && ($cleanVal === '' || !str_contains($rowVal, $cleanVal))) {
                                        $match = false;
                                        break;
                                    }
                                }
                            } else {
                                $cleanVal = is_string($val) ? trim($val, '%') : '';
                                $foundInAnyField = false;
                                foreach ($row as $colVal) {
                                    if (is_string($colVal) && $cleanVal !== '' && str_contains(strtolower($colVal), strtolower($cleanVal))) {
                                        $foundInAnyField = true;
                                        break;
                                    }
                                }
                                if (!$foundInAnyField) {
                                    $match = false;
                                    break;
                                }
                            }
                        }

                        if ($match) {
                            $filtered[] = $row;
                        }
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

                    if (str_contains($this->sql, 'COUNT(*)')) {
                        $filtered = [['COUNT(*)' => count($filtered)]];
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
                    $id = $params['_id'] ?? $params['id'] ?? $params[':id'] ?? null;
                    $userId = $params['user_id'] ?? $params[':user_id'] ?? null;
                    $threadId = $params['thread_id'] ?? $params[':thread_id'] ?? null;
                    $page = $params['page_identifier'] ?? $params[':page_identifier'] ?? $params['page'] ?? $params[':page'] ?? null;

                    $rows = $this->pdo->getRows($this->tableName);
                    foreach ($rows as $idx => $r) {
                        $match = false;
                        if ($id !== null && isset($r['id']) && (string)$r['id'] === (string)$id) {
                            $match = true;
                        } elseif ($userId !== null && isset($r['user_id']) && (string)$r['user_id'] === (string)$userId) {
                            $match = true;
                        } elseif ($threadId !== null && isset($r['thread_id']) && (string)$r['thread_id'] === (string)$threadId) {
                            $match = true;
                        } elseif ($page !== null && isset($r['page_identifier']) && (string)$r['page_identifier'] === (string)$page) {
                            $match = true;
                        }

                        if ($match) {
                            foreach ($params as $k => $v) {
                                $cleanK = ltrim((string)$k, ':');
                                if (!str_starts_with($cleanK, '_')) {
                                    $rows[$idx][$cleanK] = $v;
                                }
                            }
                        }
                    }
                    $this->pdo->setRows($this->tableName, $rows);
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
                        $this->pdo->setRows($this->tableName, []);
                        return true;
                    }
                    $filtered = array_values(array_filter($rows, function ($r) use ($params) {
                        foreach ($params as $k => $v) {
                            $field = ltrim((string)$k, ':');
                            if (str_starts_with($field, 'p_')) {
                                $field = substr($field, 2);
                            }
                            if (isset($r[$field]) && (string)$r[$field] === (string)$v) {
                                return false;
                            }
                        }
                        return true;
                    }));
                    $this->pdo->setRows($this->tableName, $filtered);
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
