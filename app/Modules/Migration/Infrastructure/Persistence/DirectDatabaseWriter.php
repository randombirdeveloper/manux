<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Persistence;

use App\Database\Connection;
use App\Modules\Migration\Application\Port\DirectDatabaseWriterInterface;
use PDO;
use RuntimeException;

final class DirectDatabaseWriter implements DirectDatabaseWriterInterface
{
    private ?Connection $connection;
    private ?PDO $pdo = null;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection;
    }

    private function getPdo(): PDO
    {
        if ($this->pdo === null) {
            $conn = $this->connection ?? new Connection();
            $pdo = $conn->getPdo();
            if (!$pdo instanceof PDO) {
                throw new RuntimeException('Target database PDO connection could not be established.');
            }
            $this->pdo = $pdo;
        }
        return $this->pdo;
    }

    public function insert(string $table, array $data): int|string
    {
        if (empty($data)) {
            return 0;
        }

        $columns = array_keys($data);
        $quotedColumns = array_map(fn ($c) => '`' . str_replace('`', '``', (string)$c) . '`', $columns);
        $placeholders = array_fill(0, count($columns), '?');

        $sql = "INSERT INTO `{$table}` (" . implode(', ', $quotedColumns) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $pdo = $this->getPdo();
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_values($data));

        $lastId = $pdo->lastInsertId();
        return is_numeric($lastId) && (int)$lastId > 0 ? (int)$lastId : (string)$lastId;
    }

    public function insertBatch(string $table, array $rows): void
    {
        if (empty($rows)) {
            return;
        }

        $first = reset($rows);
        if (!is_array($first) || empty($first)) {
            return;
        }

        $columns = array_keys($first);
        $quotedColumns = array_map(fn ($c) => '`' . str_replace('`', '``', (string)$c) . '`', $columns);
        $rowPlaceholder = '(' . implode(', ', array_fill(0, count($columns), '?')) . ')';

        $pdo = $this->getPdo();
        $chunks = array_chunk($rows, 100);
        foreach ($chunks as $chunk) {
            $allValues = [];
            $placeholders = [];
            foreach ($chunk as $row) {
                $placeholders[] = $rowPlaceholder;
                foreach ($columns as $col) {
                    $allValues[] = $row[$col] ?? null;
                }
            }

            $sql = "INSERT INTO `{$table}` (" . implode(', ', $quotedColumns) . ") VALUES " . implode(', ', $placeholders);
            $stmt = $pdo->prepare($sql);
            $stmt->execute($allValues);
        }
    }

    public function update(string $table, array $data, string $where, array $params = []): int
    {
        if (empty($data)) {
            return 0;
        }

        $setParts = [];
        $values = [];
        foreach ($data as $col => $val) {
            $setParts[] = '`' . str_replace('`', '``', (string)$col) . '` = ?';
            $values[] = $val;
        }

        $sql = "UPDATE `{$table}` SET " . implode(', ', $setParts) . " WHERE {$where}";
        $stmt = $this->getPdo()->prepare($sql);
        $stmt->execute(array_merge($values, $params));

        return $stmt->rowCount();
    }

    public function execute(string $sql, array $params = []): int
    {
        $stmt = $this->getPdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public function deleteByIds(string $table, array $ids, string $idColumn = 'id'): int
    {
        $validIds = array_filter($ids, fn ($id) => is_numeric($id) || !empty($id));
        if (empty($validIds)) {
            return 0;
        }

        $deleted = 0;
        $chunks = array_chunk(array_values($validIds), 500);
        foreach ($chunks as $chunk) {
            $placeholders = implode(', ', array_fill(0, count($chunk), '?'));
            $sql = "DELETE FROM `{$table}` WHERE `{$idColumn}` IN ({$placeholders})";
            $stmt = $this->getPdo()->prepare($sql);
            $stmt->execute($chunk);
            $deleted += $stmt->rowCount();
        }

        return $deleted;
    }

    public function updateByIds(string $table, array $data, array $ids, string $idColumn = 'id'): int
    {
        $validIds = array_filter($ids, fn ($id) => is_numeric($id) || !empty($id));
        if (empty($validIds) || empty($data)) {
            return 0;
        }

        $setParts = [];
        $values = [];
        foreach ($data as $col => $val) {
            $setParts[] = '`' . str_replace('`', '``', (string)$col) . '` = ?';
            $values[] = $val;
        }

        $updated = 0;
        $chunks = array_chunk(array_values($validIds), 500);
        foreach ($chunks as $chunk) {
            $placeholders = implode(', ', array_fill(0, count($chunk), '?'));
            $sql = "UPDATE `{$table}` SET " . implode(', ', $setParts) . " WHERE `{$idColumn}` IN ({$placeholders})";
            $stmt = $this->getPdo()->prepare($sql);
            $stmt->execute(array_merge($values, $chunk));
            $updated += $stmt->rowCount();
        }

        return $updated;
    }

    public function deleteWhere(string $table, string $where, array $params = []): int
    {
        $sql = "DELETE FROM `{$table}` WHERE {$where}";
        $stmt = $this->getPdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public function queryRows(string $sql, array $params = []): array
    {
        $stmt = $this->getPdo()->prepare($sql);
        $stmt->execute($params);
        $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return is_array($res) ? $res : [];
    }

    public function queryValue(string $sql, array $params = []): mixed
    {
        $stmt = $this->getPdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    public function countOrphanPosts(): int
    {
        try {
            $val = $this->queryValue("SELECT COUNT(*) FROM posts p LEFT JOIN threads t ON p.thread_id = t.id WHERE t.id IS NULL AND p.thread_id > 0");
            return is_numeric($val) ? (int)$val : 0;
        } catch (\Throwable $e) {
            error_log('[migration] ' . $e->getMessage());
            return 0;
        }
    }

    public function countOrphanThreads(): int
    {
        try {
            $val = $this->queryValue("SELECT COUNT(*) FROM threads t LEFT JOIN categories c ON t.category_id = c.id WHERE c.id IS NULL AND t.category_id > 0");
            return is_numeric($val) ? (int)$val : 0;
        } catch (\Throwable $e) {
            error_log('[migration] ' . $e->getMessage());
            return 0;
        }
    }

    public function beginTransaction(): void
    {
        $pdo = $this->getPdo();
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
        }
    }

    public function commit(): void
    {
        $pdo = $this->getPdo();
        if ($pdo->inTransaction()) {
            $pdo->commit();
        }
    }

    public function rollBack(): void
    {
        $pdo = $this->getPdo();
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
}
