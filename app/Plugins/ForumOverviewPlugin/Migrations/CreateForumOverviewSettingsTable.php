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
        $dialect = $this->dialect($pdo);
        $idDef = $dialect->autoIncrementPrimaryKeySql();
        $opts = $dialect->tableOptionsSql();

        $pdo->exec("CREATE TABLE IF NOT EXISTS forum_overview_settings (
            id {$idDef},
            tenant_key VARCHAR(100) NOT NULL UNIQUE,
            config_json TEXT NOT NULL,
            schema_version INTEGER NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        ){$opts}");
        $this->addIndex($pdo, 'forum_overview_settings', 'idx_forum_overview_tenant', ['tenant_key']);
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $this->dropTableIfExists($pdo, 'forum_overview_settings');
    }
}
