<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin\Infrastructure\Migrations;

use App\Database\MemoryPdo;
use App\Database\Migration;
use App\Database\MigrationDatabase;
use PDO;

final class CreateContentShieldTables extends Migration
{
    public function up(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $dialect = $this->dialect($pdo);
        $idDef = $dialect->autoIncrementPrimaryKeySql();
        $opts = $dialect->tableOptionsSql();

        $pdo->exec("CREATE TABLE IF NOT EXISTS content_shield_categories (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(100) NOT NULL,
            default_action VARCHAR(32) NOT NULL DEFAULT 'warning_card',
            severity INTEGER NOT NULL DEFAULT 5,
            badge_color VARCHAR(32) NOT NULL DEFAULT 'rose',
            is_active INTEGER NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL
        ){$opts}");
        $this->addIndex($pdo, 'content_shield_categories', 'idx_csc_tenant_active', ['tenant_id', 'is_active']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS content_shield_rules (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            category_id INTEGER NOT NULL,
            pattern VARCHAR(255) NOT NULL,
            match_type VARCHAR(20) NOT NULL DEFAULT 'normalized',
            severity_override INTEGER NULL,
            is_active INTEGER NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL
        ){$opts}");
        $this->addIndex($pdo, 'content_shield_rules', 'idx_csr_lookup', ['tenant_id', 'is_active', 'category_id']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS content_shield_whitelist (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            word VARCHAR(100) NOT NULL,
            reason VARCHAR(255) NULL,
            created_at DATETIME NOT NULL
        ){$opts}");
        $this->addUniqueIndex($pdo, 'content_shield_whitelist', 'idx_csw_tenant_word', ['tenant_id', 'word']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS content_shield_incidents (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            content_type VARCHAR(32) NOT NULL,
            content_id INTEGER NOT NULL,
            user_id INTEGER NULL,
            matched_rule_id INTEGER NULL,
            matched_word VARCHAR(100) NOT NULL,
            original_snippet TEXT NOT NULL,
            action_taken VARCHAR(32) NOT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'pending',
            created_at DATETIME NOT NULL
        ){$opts}");
        $this->addIndex($pdo, 'content_shield_incidents', 'idx_csi_tenant_content', ['tenant_id', 'content_type', 'content_id']);
        $this->addIndex($pdo, 'content_shield_incidents', 'idx_csi_status', ['tenant_id', 'status']);
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $this->dropTableIfExists($pdo, 'content_shield_incidents');
        $this->dropTableIfExists($pdo, 'content_shield_whitelist');
        $this->dropTableIfExists($pdo, 'content_shield_rules');
        $this->dropTableIfExists($pdo, 'content_shield_categories');
    }
}
