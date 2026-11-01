<?php

declare(strict_types=1);

namespace App\Plugins\CookieConsentPlugin\Infrastructure\Migrations;

use App\Database\MemoryPdo;
use App\Database\Migration;
use App\Database\MigrationDatabase;
use PDO;

final class CreateCookieConsentTables extends Migration
{
    public function up(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $dialect = $this->dialect($pdo);
        $idDef = $dialect->autoIncrementPrimaryKeySql();
        $opts = $dialect->tableOptionsSql();

        $pdo->exec("CREATE TABLE IF NOT EXISTS cookie_consent_settings (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            setting_key VARCHAR(100) NOT NULL,
            setting_value TEXT NOT NULL,
            updated_at DATETIME NOT NULL
        ){$opts}");
        $this->addUniqueIndex($pdo, 'cookie_consent_settings', 'idx_ccs_tenant_key', ['tenant_id', 'setting_key']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS cookie_consent_logs (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            consent_token VARCHAR(64) NOT NULL,
            user_id INTEGER NULL,
            ip_hash VARCHAR(64) NOT NULL,
            user_agent VARCHAR(255) NOT NULL DEFAULT '',
            policy_version VARCHAR(32) NOT NULL DEFAULT '1.0',
            necessary INTEGER NOT NULL DEFAULT 1,
            functional INTEGER NOT NULL DEFAULT 0,
            analytics INTEGER NOT NULL DEFAULT 0,
            marketing INTEGER NOT NULL DEFAULT 0,
            decision_mode VARCHAR(32) NOT NULL DEFAULT 'custom',
            created_at DATETIME NOT NULL
        ){$opts}");
        $this->addIndex($pdo, 'cookie_consent_logs', 'idx_ccl_tenant_created', ['tenant_id', 'created_at']);
        $this->addIndex($pdo, 'cookie_consent_logs', 'idx_ccl_token', ['consent_token']);
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $this->dropTableIfExists($pdo, 'cookie_consent_logs');
        $this->dropTableIfExists($pdo, 'cookie_consent_settings');
    }
}
