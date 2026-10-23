<?php

declare(strict_types=1);

namespace App\Database\Memory;

use App\Database\MemoryPdo;
use App\Database\MemoryPdoStatement;

class MemoryInsertStatement extends MemoryPdoStatement
{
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

        $paramValues = array_values($params);
        foreach ($this->cols as $i => $col) {
            $val = $params[$col] ?? $params[$i] ?? $params[':' . $col] ?? ($paramValues[$i] ?? null);
            $row[$col] = $val;
        }

        $this->pdo->addRow($this->tableName, $row);
        return true;
    }
}
