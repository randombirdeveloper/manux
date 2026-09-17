<?php

declare(strict_types=1);

namespace App\Database\Memory;

use App\Database\MemoryPdo;
use App\Database\MemoryPdoStatement;

class MemoryDeleteStatement extends MemoryPdoStatement
{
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
}
