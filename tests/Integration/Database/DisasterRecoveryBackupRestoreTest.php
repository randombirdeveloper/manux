<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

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

        $this->pdo = new PDO('sqlite:' . $this->tempDb);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->pdo->exec('CREATE TABLE categories (id INTEGER PRIMARY KEY, name TEXT)');
        $this->pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, email TEXT)');
        $this->pdo->exec('CREATE TABLE threads (id INTEGER PRIMARY KEY, title TEXT, user_id INTEGER)');
        $this->pdo->exec('CREATE TABLE posts (id INTEGER PRIMARY KEY, content TEXT, thread_id INTEGER)');
        $this->pdo->exec('CREATE TABLE badges (id INTEGER PRIMARY KEY, name TEXT)');

        $this->pdo->exec("INSERT INTO categories VALUES (1, 'Tech')");
        $this->pdo->exec("INSERT INTO users VALUES (1, 'admin', 'admin@example.com')");
        $this->pdo->exec("INSERT INTO threads VALUES (1, 'First Thread', 1)");
        $this->pdo->exec("INSERT INTO posts VALUES (1, 'Hello World', 1)");
        $this->pdo->exec("INSERT INTO badges VALUES (1, 'Early Adopter')");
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
            $placeholderList = implode(', ', array_map(fn($c) => ":{$c}", $cols));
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
