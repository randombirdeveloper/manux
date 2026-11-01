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
        $dialect = $this->dialect($pdo);
        $idDef = $dialect->autoIncrementPrimaryKeySql();
        $opts = $dialect->tableOptionsSql();

        $pdo->exec("CREATE TABLE IF NOT EXISTS mini_reviews (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            user_id INTEGER NOT NULL,
            media_id INTEGER NULL,
            media_title VARCHAR(255) NOT NULL,
            score DECIMAL(3,1) NOT NULL DEFAULT 10.0,
            summary TEXT NOT NULL,
            pros_json TEXT NOT NULL,
            cons_json TEXT NOT NULL,
            spoiler_episode DECIMAL(6,2) NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        ){$opts}");
        $this->addIndex($pdo, 'mini_reviews', 'idx_mini_reviews_media', ['tenant_id', 'media_id']);
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $this->dropTableIfExists($pdo, 'mini_reviews');
    }
}
