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
        $dialect = $this->dialect($pdo);
        $idDef = $dialect->autoIncrementPrimaryKeySql();
        $opts = $dialect->tableOptionsSql();

        $pdo->exec("CREATE TABLE IF NOT EXISTS lore_entries (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            user_id INTEGER NOT NULL,
            media_id INTEGER NULL,
            type VARCHAR(32) NOT NULL DEFAULT 'lore',
            title VARCHAR(255) NOT NULL,
            content TEXT NOT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'proposal',
            current_revision_id INTEGER NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        ){$opts}");
        $this->addIndex($pdo, 'lore_entries', 'idx_lore_entries_media', ['tenant_id', 'media_id']);
        $this->addIndex($pdo, 'lore_entries', 'idx_lore_entries_type', ['tenant_id', 'type', 'status']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS lore_revisions (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            entry_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            title VARCHAR(255) NOT NULL,
            content TEXT NOT NULL,
            change_summary VARCHAR(500) NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'pending',
            moderator_user_id INTEGER NULL,
            reviewed_at DATETIME NULL,
            created_at DATETIME NOT NULL
        ){$opts}");
        $this->addIndex($pdo, 'lore_revisions', 'idx_lore_revisions_entry', ['tenant_id', 'entry_id']);
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $this->dropTableIfExists($pdo, 'lore_revisions');
        $this->dropTableIfExists($pdo, 'lore_entries');
    }
}
