<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

class MemoryPdoStatement
{
    private array $results = [];
    private int $affectedRows = 0;
    private int $cursor = 0;

    public function __construct(array $results = [], int $affectedRows = 0)
    {
        $this->results = $results;
        $this->affectedRows = $affectedRows;
    }

    public function execute(array $params = []): bool
    {
        return true;
    }

    public function fetchAll(int $mode = PDO::FETCH_ASSOC): array
    {
        return $this->results;
    }

    public function fetch(int $mode = PDO::FETCH_ASSOC): mixed
    {
        if (!isset($this->results[$this->cursor])) {
            return false;
        }
        $row = $this->results[$this->cursor];
        $this->cursor++;
        return $row;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        $row = $this->fetch();
        if ($row === false) {
            return false;
        }
        $values = array_values($row);
        return $values[$column] ?? false;
    }

    public function rowCount(): int
    {
        return $this->affectedRows;
    }
}

class MemoryPdo
{
    private array $tables = [];
    private int $lastInsertId = 0;
    private bool $inTransaction = false;

    public function getAttribute(int $attribute): mixed
    {
        if ($attribute === PDO::ATTR_DRIVER_NAME) {
            return 'sqlite';
        }
        return null;
    }

    public function exec(string $statement): int
    {
        if (preg_match('/CREATE TABLE IF NOT EXISTS ([a-zA-Z0-9_]+)/i', $statement, $m)) {
            $tableName = $m[1];
            if (!isset($this->tables[$tableName])) {
                $this->tables[$tableName] = [];
            }
            return 0;
        }

        if (preg_match('/DROP TABLE IF EXISTS ([a-zA-Z0-9_]+)/i', $statement, $m)) {
            unset($this->tables[$m[1]]);
            return 0;
        }

        return 0;
    }

    public function prepare(string $statement): MemoryPdoStatement
    {
        // 1. SELECT GET_LOCK / RELEASE_LOCK
        if (str_contains($statement, 'GET_LOCK') || str_contains($statement, 'RELEASE_LOCK')) {
            return new MemoryPdoStatement([['acquired' => 1, 'released' => 1]]);
        }

        // 2. INSERT INTO table (cols) VALUES (params)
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

                    foreach ($this->cols as $idx => $col) {
                        $paramKey = $col;
                        $val = $params[$paramKey] ?? null;
                        $row[$col] = $val;
                    }

                    $this->pdo->addRow($this->tableName, $row);
                    return true;
                }
            };
        }

        // 3. SELECT * / COUNT(*) / MAX(...) FROM table
        if (preg_match('/SELECT (?:MAX\(batch\)|COUNT\(\*\)|migration|\*|[a-zA-Z0-9_,\s]+) FROM ([a-zA-Z0-9_]+)/i', $statement, $m)) {
            $tableName = $m[1];

            return new class($this, $tableName, $statement) extends MemoryPdoStatement {
                private MemoryPdo $pdo;
                private string $tableName;
                private string $sql;

                public function __construct(MemoryPdo $pdo, string $tableName, string $sql)
                {
                    parent::__construct([], 0);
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

                            $cleanVal = trim((string)$val, '%');

                            if (array_key_exists($paramKey, $row)) {
                                if ((string)$row[$paramKey] !== (string)$val && !str_contains((string)$row[$paramKey], $cleanVal)) {
                                    $match = false;
                                    break;
                                }
                            } else {
                                // Search across text/string fields in row for wildcard query
                                $foundInAnyField = false;
                                foreach ($row as $colVal) {
                                    if (is_string($colVal) && str_contains(strtolower($colVal), strtolower($cleanVal))) {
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

        // 4. UPDATE table SET ...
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
                    $id = $params['_id'] ?? $params['id'] ?? null;
                    if ($id !== null) {
                        $rows = $this->pdo->getRows($this->tableName);
                        foreach ($rows as $idx => $r) {
                            if (isset($r['id']) && (string)$r['id'] === (string)$id) {
                                foreach ($params as $k => $v) {
                                    if (!str_starts_with($k, '_')) {
                                        $rows[$idx][$k] = $v;
                                    }
                                }
                            }
                        }
                        $this->pdo->setRows($this->tableName, $rows);
                    }
                    return true;
                }
            };
        }

        // 5. DELETE FROM table ...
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
                    $mig = $params['migration'] ?? null;
                    if ($mig !== null) {
                        $rows = $this->pdo->getRows($this->tableName);
                        $filtered = array_values(array_filter($rows, fn($r) => ($r['migration'] ?? '') !== $mig));
                        $this->pdo->setRows($this->tableName, $filtered);
                    }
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
    public function incrementLastInsertId(): int { $this->lastInsertId++; return $this->lastInsertId; }

    public function addRow(string $table, array $row): void
    {
        $this->tables[$table][] = $row;
    }

    public function getRows(string $table): array
    {
        return $this->tables[$table] ?? [];
    }

    public function setRows(string $table, array $rows): void
    {
        $this->tables[$table] = $rows;
    }
}
