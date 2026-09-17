<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

class MemoryPdoStatement
{
    protected array $results = [];
    protected int $affectedRows = 0;
    protected int $cursor = 0;
    protected ?string $selectedColumn = null;

    public function __construct(array $results = [], int $affectedRows = 0, ?string $selectedColumn = null)
    {
        $this->results = $results;
        $this->affectedRows = $affectedRows;
        $this->selectedColumn = $selectedColumn;
    }

    public function execute(array $params = []): bool
    {
        return true;
    }

    public function bindValue(string|int $param, mixed $value, int $type = PDO::PARAM_STR): bool
    {
        return true;
    }

    public function bindParam(string|int $param, mixed &$var, int $type = PDO::PARAM_STR, int $maxLength = 0, mixed $driverOptions = null): bool
    {
        return true;
    }

    public function fetchAll(int $mode = PDO::FETCH_ASSOC): array
    {
        if ($mode === PDO::FETCH_COLUMN) {
            $cols = [];
            foreach ($this->results as $row) {
                if (is_array($row)) {
                    if ($this->selectedColumn !== null && array_key_exists($this->selectedColumn, $row)) {
                        $cols[] = $row[$this->selectedColumn];
                    } else {
                        $vals = array_values($row);
                        $cols[] = $vals[0] ?? null;
                    }
                } else {
                    $cols[] = $row;
                }
            }
            return $cols;
        }
        if ($mode === PDO::FETCH_OBJ) {
            return array_map(static fn (array|object $row): object => is_object($row) ? $row : (object)$row, $this->results);
        }
        return $this->results;
    }

    public function fetch(int $mode = PDO::FETCH_DEFAULT): mixed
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
        if ($this->selectedColumn !== null && is_array($row) && array_key_exists($this->selectedColumn, $row)) {
            return $row[$this->selectedColumn];
        }
        $values = array_values($row);
        return $values[$column] ?? false;
    }

    public function rowCount(): int
    {
        return $this->affectedRows;
    }

    public function setAffectedRows(int $count): void
    {
        $this->affectedRows = $count;
    }

    public function setResults(array $results): void
    {
        $this->results = $results;
        $this->cursor = 0;
    }
}
