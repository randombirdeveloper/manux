<?php

declare(strict_types=1);

namespace App\Plugins\EpisodeDiscussionPlugin\Migrations;

use App\Database\Migration;
use PDO;

final class CreateEpisodeReleasesTable extends Migration
{
    public function up(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $driver = $this->driver($pdo);

        if ($driver === 'sqlite') {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS episode_releases (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    tenant_id TEXT NOT NULL DEFAULT 'default',
                    source_key TEXT NOT NULL,
                    release_id TEXT NOT NULL,
                    media_id INTEGER NOT NULL,
                    media_title TEXT NOT NULL,
                    episode_number REAL NOT NULL,
                    airing_at INTEGER NOT NULL,
                    thread_id INTEGER NULL,
                    status TEXT NOT NULL DEFAULT 'pending',
                    error_message TEXT NULL,
                    created_at TEXT NOT NULL,
                    updated_at TEXT NOT NULL
                )
            ");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_ep_releases_status ON episode_releases (tenant_id, status, airing_at)");
            $pdo->exec("CREATE UNIQUE INDEX IF NOT EXISTS idx_ep_releases_unique ON episode_releases (tenant_id, source_key, release_id)");
        } else {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS episode_releases (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                    source_key VARCHAR(64) NOT NULL,
                    release_id VARCHAR(128) NOT NULL,
                    media_id INT UNSIGNED NOT NULL,
                    media_title VARCHAR(255) NOT NULL,
                    episode_number DECIMAL(6,2) NOT NULL,
                    airing_at INT UNSIGNED NOT NULL,
                    thread_id INT UNSIGNED NULL,
                    status VARCHAR(32) NOT NULL DEFAULT 'pending',
                    error_message TEXT NULL,
                    created_at DATETIME NOT NULL,
                    updated_at DATETIME NOT NULL,
                    INDEX idx_ep_releases_status (tenant_id, status, airing_at),
                    UNIQUE KEY idx_ep_releases_unique (tenant_id, source_key, release_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
        }
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $pdo->exec("DROP TABLE IF EXISTS episode_releases;");
    }
}
