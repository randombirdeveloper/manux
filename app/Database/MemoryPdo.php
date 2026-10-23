<?php

declare(strict_types=1);

namespace App\Database;

use App\Database\Memory\MemoryDeleteStatement;
use App\Database\Memory\MemoryInsertStatement;
use App\Database\Memory\MemorySelectStatement;
use App\Database\Memory\MemoryUpdateStatement;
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
            $this->storageFile = $storageFile ?? \App\Core\Path::storage('memory_db.json');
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
        if (preg_match('/CREATE TABLE IF NOT EXISTS `?([a-zA-Z0-9_]+)`?/i', $statement, $m)) {
            $tableName = $m[1];
            if (!isset($this->tables[$tableName])) {
                $this->tables[$tableName] = [];
                $this->saveToDisk();
            }
            return 0;
        }

        if (preg_match('/DROP TABLE IF EXISTS `?([a-zA-Z0-9_]+)`?/i', $statement, $m)) {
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

        if (preg_match('/INSERT INTO `?([a-zA-Z0-9_]+)`?\s*\(([^)]+)\)\s*VALUES\s*\(([^)]+)\)/i', $statement, $m)) {
            $tableName = $m[1];
            $cols = array_map(static fn (string $c): string => trim($c, " `\t\n\r\0\x0B"), explode(',', $m[2]));

            return new MemoryInsertStatement($this, $tableName, $cols);
        }

        if (preg_match('/SELECT\s+(.+?)\s+FROM\s+`?([a-zA-Z0-9_]+)`?/i', $statement, $m)) {
            $selectedColRaw = trim($m[1], " `");
            $tableName = $m[2];
            $selectedCol = preg_match('/^[a-zA-Z0-9_]+$/', $selectedColRaw) ? $selectedColRaw : null;

            return new MemorySelectStatement($this, $tableName, $statement, $selectedCol);
        }

        if (preg_match('/UPDATE `?([a-zA-Z0-9_]+)`? SET/i', $statement, $m)) {
            $tableName = $m[1];

            return new MemoryUpdateStatement($this, $tableName, $statement);
        }

        if (preg_match('/DELETE FROM `?([a-zA-Z0-9_]+)`?/i', $statement, $m)) {
            $tableName = $m[1];

            return new MemoryDeleteStatement($this, $tableName);
        }

        return new MemoryPdoStatement();
    }

    public function query(string $statement): MemoryPdoStatement
    {
        $stmt = $this->prepare($statement);
        $stmt->execute();
        return $stmt;
    }

    public function beginTransaction(): bool
    {
        $this->inTransaction = true;
        return true;
    }
    public function commit(): bool
    {
        $this->inTransaction = false;
        return true;
    }
    public function rollBack(): bool
    {
        $this->inTransaction = false;
        return true;
    }
    public function inTransaction(): bool
    {
        return $this->inTransaction;
    }
    public function lastInsertId(): string
    {
        return (string)$this->lastInsertId;
    }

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

    public function hasTable(string $table): bool
    {
        return array_key_exists($table, $this->tables);
    }

    public function getTables(): array
    {
        return $this->tables;
    }
}
