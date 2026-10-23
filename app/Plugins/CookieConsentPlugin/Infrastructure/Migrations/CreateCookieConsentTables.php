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
        $driver = $this->driver($pdo);

        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS cookie_consent_settings (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                setting_key VARCHAR(100) NOT NULL,
                setting_value TEXT NOT NULL,
                updated_at DATETIME NOT NULL
            )");
            $pdo->exec("CREATE UNIQUE INDEX IF NOT EXISTS idx_ccs_tenant_key ON cookie_consent_settings (tenant_id, setting_key)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS cookie_consent_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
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
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_ccl_tenant_created ON cookie_consent_logs (tenant_id, created_at)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_ccl_token ON cookie_consent_logs (consent_token)");
            return;
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS cookie_consent_settings (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            setting_key VARCHAR(100) NOT NULL,
            setting_value TEXT NOT NULL,
            updated_at DATETIME NOT NULL,
            UNIQUE INDEX idx_ccs_tenant_key (tenant_id, setting_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS cookie_consent_logs (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            consent_token VARCHAR(64) NOT NULL,
            user_id INT UNSIGNED NULL,
            ip_hash VARCHAR(64) NOT NULL,
            user_agent VARCHAR(255) NOT NULL DEFAULT '',
            policy_version VARCHAR(32) NOT NULL DEFAULT '1.0',
            necessary TINYINT(1) NOT NULL DEFAULT 1,
            functional TINYINT(1) NOT NULL DEFAULT 0,
            analytics TINYINT(1) NOT NULL DEFAULT 0,
            marketing TINYINT(1) NOT NULL DEFAULT 0,
            decision_mode VARCHAR(32) NOT NULL DEFAULT 'custom',
            created_at DATETIME NOT NULL,
            INDEX idx_ccl_tenant_created (tenant_id, created_at),
            INDEX idx_ccl_token (consent_token)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $this->dropTableIfExists($pdo, 'cookie_consent_logs');
        $this->dropTableIfExists($pdo, 'cookie_consent_settings');
    }
}
