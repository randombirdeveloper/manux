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
        $dialect = $this->dialect($pdo);
        $idDef = $dialect->autoIncrementPrimaryKeySql();
        $opts = $dialect->tableOptionsSql();

        $pdo->exec("CREATE TABLE IF NOT EXISTS episode_releases (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            source_key VARCHAR(64) NOT NULL,
            release_id VARCHAR(128) NOT NULL,
            media_id INTEGER NOT NULL,
            media_title VARCHAR(255) NOT NULL,
            episode_number DECIMAL(6,2) NOT NULL,
            airing_at INTEGER NOT NULL,
            thread_id INTEGER NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'pending',
            error_message TEXT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        ){$opts}");
        $this->addIndex($pdo, 'episode_releases', 'idx_ep_releases_status', ['tenant_id', 'status', 'airing_at']);
        $this->addUniqueIndex($pdo, 'episode_releases', 'idx_ep_releases_unique', ['tenant_id', 'source_key', 'release_id']);
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $this->dropTableIfExists($pdo, 'episode_releases');
    }
}
