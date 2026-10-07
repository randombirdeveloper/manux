<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use PDO;
use PHPUnit\Framework\TestCase;

final class DisasterRecoveryBackupRestoreTest extends TestCase
{
    private string $tempDb;
    private string $backupFile;
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->tempDb = sys_get_temp_dir() . '/test_dr_' . uniqid('', true) . '.sqlite';
        $this->backupFile = sys_get_temp_dir() . '/backup_' . uniqid('', true) . '.json';

        $connection = new Connection(['driver' => 'sqlite', 'database' => $this->tempDb]);
        (new MigrationRunner($connection))->runUp();
        $this->pdo = $connection->getPdo();
        $em = new EntityManager($connection);

        $now = '2026-09-01 12:00:00';
        $em->tableUpsert('categories', ['id' => 1, 'name' => 'Tech', 'slug' => 'tech', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $em->tableUpsert('users', ['id' => 1, 'username' => 'admin', 'email' => 'admin@example.com', 'password_hash' => 'hash', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $em->tableUpsert('threads', ['id' => 1, 'title' => 'First Thread', 'slug' => 'first-thread', 'category_id' => 1, 'user_id' => 1, 'created_at' => $now, 'updated_at' => $now], ['id']);
        $em->tableUpsert('posts', ['id' => 1, 'thread_id' => 1, 'user_id' => 1, 'content' => 'Hello World', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $em->tableUpsert('badges', ['id' => 1, 'name' => 'Early Adopter', 'description' => 'Desc', 'icon' => 'star', 'created_at' => $now], ['id']);
    }

    protected function tearDown(): void
    {
        unset($this->pdo);
        if (file_exists($this->tempDb)) {
            @unlink($this->tempDb);
        }
        if (file_exists($this->backupFile)) {
            @unlink($this->backupFile);
        }
    }

    public function testDatabaseDumpDropRestoreAndVerifyIdentical(): void
    {
        $tables = ['categories', 'users', 'threads', 'posts', 'badges'];
        $initialData = [];
        foreach ($tables as $table) {
            $stmt = $this->pdo->query("SELECT * FROM {$table} ORDER BY id ASC");
            $initialData[$table] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        $dump = [
            'created_at' => date('c'),
            'tables' => $initialData,
        ];
        file_put_contents($this->backupFile, json_encode($dump, JSON_PRETTY_PRINT));

        self::assertFileExists($this->backupFile);

        foreach ($tables as $table) {
            $this->pdo->exec("DELETE FROM {$table}");
            $stmt = $this->pdo->query("SELECT COUNT(*) FROM {$table}");
            self::assertSame(0, (int)$stmt->fetchColumn());
        }

        $backupContent = json_decode((string)file_get_contents($this->backupFile), true);
        self::assertIsArray($backupContent);

        $this->pdo->beginTransaction();
        foreach ($backupContent['tables'] as $table => $rows) {
            if ($rows === []) {
                continue;
            }
            $cols = array_keys($rows[0]);
            $colList = implode(', ', $cols);
            $placeholderList = implode(', ', array_map(fn ($c) => ":{$c}", $cols));
            $stmt = $this->pdo->prepare("INSERT INTO {$table} ({$colList}) VALUES ({$placeholderList})");
            foreach ($rows as $row) {
                $stmt->execute($row);
            }
        }
        $this->pdo->commit();

        $restoredData = [];
        foreach ($tables as $table) {
            $stmt = $this->pdo->query("SELECT * FROM {$table} ORDER BY id ASC");
            $restoredData[$table] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        self::assertSame($initialData, $restoredData);
    }
}
