<?php

declare(strict_types=1);

namespace App\Plugins\AnimeEmotesPlugin\Infrastructure\Migrations;

use App\Database\MemoryPdo;
use App\Database\Migration;
use App\Database\MigrationDatabase;
use PDO;

final class CreateAnimeEmotesTables extends Migration
{
    public function up(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $driver = $this->driver($pdo);

        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS anime_emote_categories (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                name VARCHAR(100) NOT NULL,
                slug VARCHAR(100) NOT NULL,
                icon VARCHAR(64) NULL,
                order_num INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_aec_tenant_active ON anime_emote_categories (tenant_id, is_active, order_num)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS anime_emotes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                category_id INTEGER NULL,
                code VARCHAR(64) NOT NULL,
                name VARCHAR(100) NOT NULL,
                type VARCHAR(20) NOT NULL DEFAULT 'emoji',
                url VARCHAR(500) NOT NULL,
                thumbnail_url VARCHAR(500) NULL,
                width INTEGER NOT NULL DEFAULT 32,
                height INTEGER NOT NULL DEFAULT 32,
                is_animated INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1,
                order_num INTEGER NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )");
            $pdo->exec("CREATE UNIQUE INDEX IF NOT EXISTS idx_ae_tenant_code ON anime_emotes (tenant_id, code)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_ae_cat_active ON anime_emotes (tenant_id, category_id, is_active, order_num)");
            return;
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS anime_emote_categories (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(100) NOT NULL,
            icon VARCHAR(64) NULL,
            order_num INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL,
            INDEX idx_aec_tenant_active (tenant_id, is_active, order_num)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS anime_emotes (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            category_id INT UNSIGNED NULL,
            code VARCHAR(64) NOT NULL,
            name VARCHAR(100) NOT NULL,
            type VARCHAR(20) NOT NULL DEFAULT 'emoji',
            url VARCHAR(500) NOT NULL,
            thumbnail_url VARCHAR(500) NULL,
            width INT UNSIGNED NOT NULL DEFAULT 32,
            height INT UNSIGNED NOT NULL DEFAULT 32,
            is_animated TINYINT(1) NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            order_num INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            UNIQUE INDEX idx_ae_tenant_code (tenant_id, code),
            INDEX idx_ae_cat_active (tenant_id, category_id, is_active, order_num)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $this->dropTableIfExists($pdo, 'anime_emotes');
        $this->dropTableIfExists($pdo, 'anime_emote_categories');
    }
}
