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
