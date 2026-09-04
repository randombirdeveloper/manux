<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Migrations;

use App\Database\Migration;
use PDO;

class CreateForumOverviewSettingsTable extends Migration
{
    public function up(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $driver = $this->driver($pdo);

        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS forum_overview_settings (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_key VARCHAR(100) NOT NULL UNIQUE,
                config_json TEXT NOT NULL,
                schema_version INTEGER NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_forum_overview_tenant ON forum_overview_settings (tenant_key)");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS forum_overview_settings (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tenant_key VARCHAR(100) NOT NULL UNIQUE,
                config_json TEXT NOT NULL,
                schema_version INT NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                INDEX idx_forum_overview_tenant (tenant_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $this->dropTableIfExists($pdo, 'forum_overview_settings');
    }
}
