<?php

declare(strict_types=1);

namespace App\Plugins\MiniReviewPlugin\Migrations;

use App\Database\Migration;
use PDO;

final class CreateMiniReviewsTable extends Migration
{
    public function up(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $driver = $this->driver($pdo);

        if ($driver === 'sqlite') {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS mini_reviews (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    tenant_id TEXT NOT NULL DEFAULT 'default',
                    user_id INTEGER NOT NULL,
                    media_id INTEGER NULL,
                    media_title TEXT NOT NULL,
                    score REAL NOT NULL DEFAULT 10.0,
                    summary TEXT NOT NULL,
                    pros_json TEXT NOT NULL DEFAULT '[]',
                    cons_json TEXT NOT NULL DEFAULT '[]',
                    spoiler_episode REAL NULL,
                    created_at TEXT NOT NULL,
                    updated_at TEXT NOT NULL
                )
            ");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_mini_reviews_media ON mini_reviews (tenant_id, media_id)");
        } else {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS mini_reviews (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                    user_id INT UNSIGNED NOT NULL,
                    media_id INT UNSIGNED NULL,
                    media_title VARCHAR(255) NOT NULL,
                    score DECIMAL(3,1) NOT NULL DEFAULT 10.0,
                    summary TEXT NOT NULL,
                    pros_json TEXT NOT NULL,
                    cons_json TEXT NOT NULL,
                    spoiler_episode DECIMAL(6,2) NULL,
                    created_at DATETIME NOT NULL,
                    updated_at DATETIME NOT NULL,
                    INDEX idx_mini_reviews_media (tenant_id, media_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
        }
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $pdo->exec("DROP TABLE IF EXISTS mini_reviews;");
    }
}
