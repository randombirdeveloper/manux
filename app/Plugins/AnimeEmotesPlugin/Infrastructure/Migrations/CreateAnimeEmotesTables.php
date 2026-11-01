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
        $dialect = $this->dialect($pdo);
        $idDef = $dialect->autoIncrementPrimaryKeySql();
        $opts = $dialect->tableOptionsSql();

        $pdo->exec("CREATE TABLE IF NOT EXISTS anime_emote_categories (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(100) NOT NULL,
            icon VARCHAR(64) NULL,
            order_num INTEGER NOT NULL DEFAULT 0,
            is_active INTEGER NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL
        ){$opts}");
        $this->addIndex($pdo, 'anime_emote_categories', 'idx_aec_tenant_active', ['tenant_id', 'is_active', 'order_num']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS anime_emotes (
            id {$idDef},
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
        ){$opts}");
        $this->addUniqueIndex($pdo, 'anime_emotes', 'idx_ae_tenant_code', ['tenant_id', 'code']);
        $this->addIndex($pdo, 'anime_emotes', 'idx_ae_cat_active', ['tenant_id', 'category_id', 'is_active', 'order_num']);
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $this->dropTableIfExists($pdo, 'anime_emotes');
        $this->dropTableIfExists($pdo, 'anime_emote_categories');
    }
}
