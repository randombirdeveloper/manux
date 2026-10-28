<?php

declare(strict_types=1);

namespace App\Plugins\VersusPlugin\Migrations;

use App\Database\Migration;
use PDO;

final class CreateVersusMatchesTable extends Migration
{
    public function up(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $driver = $this->driver($pdo);

        if ($driver === 'sqlite') {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS versus_matches (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    tenant_id TEXT NOT NULL DEFAULT 'default',
                    thread_id INTEGER NULL,
                    title TEXT NOT NULL,
                    char1_name TEXT NOT NULL,
                    char1_form TEXT NULL,
                    char1_image TEXT NULL,
                    char2_name TEXT NOT NULL,
                    char2_form TEXT NULL,
                    char2_image TEXT NULL,
                    conditions TEXT NULL,
                    stats_json TEXT NOT NULL DEFAULT '{}',
                    char1_votes INTEGER NOT NULL DEFAULT 0,
                    char2_votes INTEGER NOT NULL DEFAULT 0,
                    status TEXT NOT NULL DEFAULT 'active',
                    winner TEXT NULL,
                    created_at TEXT NOT NULL,
                    updated_at TEXT NOT NULL
                )
            ");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_versus_matches_thread ON versus_matches (tenant_id, thread_id)");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS versus_votes (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    tenant_id TEXT NOT NULL DEFAULT 'default',
                    match_id INTEGER NOT NULL,
                    user_id INTEGER NOT NULL,
                    choice INTEGER NOT NULL,
                    created_at TEXT NOT NULL
                )
            ");
            $pdo->exec("CREATE UNIQUE INDEX IF NOT EXISTS idx_versus_votes_unique ON versus_votes (tenant_id, match_id, user_id)");
        } else {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS versus_matches (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                    thread_id INT UNSIGNED NULL,
                    title VARCHAR(255) NOT NULL,
                    char1_name VARCHAR(255) NOT NULL,
                    char1_form VARCHAR(255) NULL,
                    char1_image VARCHAR(500) NULL,
                    char2_name VARCHAR(255) NOT NULL,
                    char2_form VARCHAR(255) NULL,
                    char2_image VARCHAR(500) NULL,
                    conditions TEXT NULL,
                    stats_json TEXT NOT NULL,
                    char1_votes INT UNSIGNED NOT NULL DEFAULT 0,
                    char2_votes INT UNSIGNED NOT NULL DEFAULT 0,
                    status VARCHAR(32) NOT NULL DEFAULT 'active',
                    winner VARCHAR(32) NULL,
                    created_at DATETIME NOT NULL,
                    updated_at DATETIME NOT NULL,
                    INDEX idx_versus_matches_thread (tenant_id, thread_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS versus_votes (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                    match_id INT UNSIGNED NOT NULL,
                    user_id INT UNSIGNED NOT NULL,
                    choice TINYINT UNSIGNED NOT NULL,
                    created_at DATETIME NOT NULL,
                    UNIQUE KEY idx_versus_votes_unique (tenant_id, match_id, user_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $pdo->exec("DROP TABLE IF EXISTS versus_votes;");
        $pdo->exec("DROP TABLE IF EXISTS versus_matches;");
    }
}
