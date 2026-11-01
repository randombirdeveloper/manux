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
        $dialect = $this->dialect($pdo);
        $idDef = $dialect->autoIncrementPrimaryKeySql();
        $opts = $dialect->tableOptionsSql();

        $pdo->exec("CREATE TABLE IF NOT EXISTS versus_matches (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            thread_id INTEGER NULL,
            title VARCHAR(255) NOT NULL,
            char1_name VARCHAR(255) NOT NULL,
            char1_form VARCHAR(255) NULL,
            char1_image VARCHAR(500) NULL,
            char2_name VARCHAR(255) NOT NULL,
            char2_form VARCHAR(255) NULL,
            char2_image VARCHAR(500) NULL,
            conditions TEXT NULL,
            stats_json TEXT NOT NULL,
            char1_votes INTEGER NOT NULL DEFAULT 0,
            char2_votes INTEGER NOT NULL DEFAULT 0,
            status VARCHAR(32) NOT NULL DEFAULT 'active',
            winner VARCHAR(32) NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        ){$opts}");
        $this->addIndex($pdo, 'versus_matches', 'idx_versus_matches_thread', ['tenant_id', 'thread_id']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS versus_votes (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            match_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            choice INTEGER NOT NULL,
            created_at DATETIME NOT NULL
        ){$opts}");
        $this->addUniqueIndex($pdo, 'versus_votes', 'idx_versus_votes_unique', ['tenant_id', 'match_id', 'user_id']);
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $this->dropTableIfExists($pdo, 'versus_votes');
        $this->dropTableIfExists($pdo, 'versus_matches');
    }
}
