<?php

declare(strict_types=1);

namespace App\Plugins\LoreArchivePlugin\Migrations;

use App\Database\Migration;
use PDO;

final class CreateLoreEntriesTable extends Migration
{
    public function up(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $driver = $this->driver($pdo);

        if ($driver === 'sqlite') {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS lore_entries (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    tenant_id TEXT NOT NULL DEFAULT 'default',
                    user_id INTEGER NOT NULL,
                    media_id INTEGER NULL,
                    type TEXT NOT NULL DEFAULT 'lore',
                    title TEXT NOT NULL,
                    content TEXT NOT NULL,
                    status TEXT NOT NULL DEFAULT 'proposal',
                    current_revision_id INTEGER NULL,
                    created_at TEXT NOT NULL,
                    updated_at TEXT NOT NULL
                )
            ");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_lore_entries_media ON lore_entries (tenant_id, media_id)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_lore_entries_type ON lore_entries (tenant_id, type, status)");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS lore_revisions (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    tenant_id TEXT NOT NULL DEFAULT 'default',
                    entry_id INTEGER NOT NULL,
                    user_id INTEGER NOT NULL,
                    title TEXT NOT NULL,
                    content TEXT NOT NULL,
                    change_summary TEXT NULL,
                    status TEXT NOT NULL DEFAULT 'pending',
                    moderator_user_id INTEGER NULL,
                    reviewed_at TEXT NULL,
                    created_at TEXT NOT NULL
                )
            ");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_lore_revisions_entry ON lore_revisions (tenant_id, entry_id)");
        } else {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS lore_entries (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                    user_id INT UNSIGNED NOT NULL,
                    media_id INT UNSIGNED NULL,
                    type VARCHAR(32) NOT NULL DEFAULT 'lore',
                    title VARCHAR(255) NOT NULL,
                    content MEDIUMTEXT NOT NULL,
                    status VARCHAR(32) NOT NULL DEFAULT 'proposal',
                    current_revision_id INT UNSIGNED NULL,
                    created_at DATETIME NOT NULL,
                    updated_at DATETIME NOT NULL,
                    INDEX idx_lore_entries_media (tenant_id, media_id),
                    INDEX idx_lore_entries_type (tenant_id, type, status)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS lore_revisions (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                    entry_id INT UNSIGNED NOT NULL,
                    user_id INT UNSIGNED NOT NULL,
                    title VARCHAR(255) NOT NULL,
                    content MEDIUMTEXT NOT NULL,
                    change_summary VARCHAR(500) NULL,
                    status VARCHAR(32) NOT NULL DEFAULT 'pending',
                    moderator_user_id INT UNSIGNED NULL,
                    reviewed_at DATETIME NULL,
                    created_at DATETIME NOT NULL,
                    INDEX idx_lore_revisions_entry (tenant_id, entry_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $pdo->exec("DROP TABLE IF EXISTS lore_revisions;");
        $pdo->exec("DROP TABLE IF EXISTS lore_entries;");
    }
}
