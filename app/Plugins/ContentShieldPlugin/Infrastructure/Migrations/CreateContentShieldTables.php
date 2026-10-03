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
        $driver = $this->driver($pdo);

        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS content_shield_categories (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                name VARCHAR(100) NOT NULL,
                slug VARCHAR(100) NOT NULL,
                default_action VARCHAR(32) NOT NULL DEFAULT 'warning_card',
                severity INTEGER NOT NULL DEFAULT 5,
                badge_color VARCHAR(32) NOT NULL DEFAULT 'rose',
                is_active INTEGER NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_csc_tenant_active ON content_shield_categories (tenant_id, is_active)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS content_shield_rules (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                category_id INTEGER NOT NULL,
                pattern VARCHAR(255) NOT NULL,
                match_type VARCHAR(20) NOT NULL DEFAULT 'normalized',
                severity_override INTEGER NULL,
                is_active INTEGER NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_csr_lookup ON content_shield_rules (tenant_id, is_active, category_id)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS content_shield_whitelist (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                word VARCHAR(100) NOT NULL,
                reason VARCHAR(255) NULL,
                created_at DATETIME NOT NULL
            )");
            $pdo->exec("CREATE UNIQUE INDEX IF NOT EXISTS idx_csw_tenant_word ON content_shield_whitelist (tenant_id, word)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS content_shield_incidents (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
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
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_csi_tenant_content ON content_shield_incidents (tenant_id, content_type, content_id)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_csi_status ON content_shield_incidents (tenant_id, status)");
            return;
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS content_shield_categories (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(100) NOT NULL,
            default_action VARCHAR(32) NOT NULL DEFAULT 'warning_card',
            severity INT NOT NULL DEFAULT 5,
            badge_color VARCHAR(32) NOT NULL DEFAULT 'rose',
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL,
            INDEX idx_csc_tenant_active (tenant_id, is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS content_shield_rules (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            category_id INT UNSIGNED NOT NULL,
            pattern VARCHAR(255) NOT NULL,
            match_type VARCHAR(20) NOT NULL DEFAULT 'normalized',
            severity_override INT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL,
            INDEX idx_csr_lookup (tenant_id, is_active, category_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS content_shield_whitelist (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            word VARCHAR(100) NOT NULL,
            reason VARCHAR(255) NULL,
            created_at DATETIME NOT NULL,
            UNIQUE INDEX idx_csw_tenant_word (tenant_id, word)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS content_shield_incidents (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            content_type VARCHAR(32) NOT NULL,
            content_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NULL,
            matched_rule_id INT UNSIGNED NULL,
            matched_word VARCHAR(100) NOT NULL,
            original_snippet TEXT NOT NULL,
            action_taken VARCHAR(32) NOT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'pending',
            created_at DATETIME NOT NULL,
            INDEX idx_csi_tenant_content (tenant_id, content_type, content_id),
            INDEX idx_csi_status (tenant_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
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
