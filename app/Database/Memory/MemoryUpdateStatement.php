<?php

declare(strict_types=1);

namespace App\Database\Memory;

use App\Database\MemoryPdo;
use App\Database\MemoryPdoStatement;

class MemoryUpdateStatement extends MemoryPdoStatement
{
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
}
