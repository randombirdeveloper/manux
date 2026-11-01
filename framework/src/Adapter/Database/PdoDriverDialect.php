<?php

declare(strict_types=1);

namespace Framework\Adapter\Database;

use PDO;

final class PdoDriverDialect
{
    private const FALLBACK_DRIVER = 'sqlite';

    public static function isFallbackDriver(PDO $pdo): bool
    {
        return strtolower((string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)) === self::FALLBACK_DRIVER;
    }

    public static function compileSelectRevisionForUpdateSql(PDO $pdo): string
    {
        if (self::isFallbackDriver($pdo)) {
            return 'SELECT revision FROM extension_state_revisions WHERE scope_key = :scope';
        }

        return 'SELECT revision FROM extension_state_revisions WHERE scope_key = :scope FOR UPDATE';
    }

    public static function compileUpsertRevisionSql(PDO $pdo): string
    {
        if (self::isFallbackDriver($pdo)) {
            return 'INSERT INTO extension_state_revisions (scope_key, revision, updated_at) VALUES (?, ?, ?) ON CONFLICT(scope_key) DO UPDATE SET revision = excluded.revision, updated_at = excluded.updated_at';
        }

        return 'INSERT INTO extension_state_revisions (scope_key, revision, updated_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE revision = VALUES(revision), updated_at = VALUES(updated_at)';
    }

    public static function compileUpsertExtensionStateSql(PDO $pdo): string
    {
        if (self::isFallbackDriver($pdo)) {
            return 'INSERT INTO extension_states (scope_key, extension_id, enabled, updated_at) VALUES (?, ?, ?, ?) ON CONFLICT(scope_key, extension_id) DO UPDATE SET enabled = excluded.enabled, updated_at = excluded.updated_at';
        }

        return 'INSERT INTO extension_states (scope_key, extension_id, enabled, updated_at) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE enabled = VALUES(enabled), updated_at = VALUES(updated_at)';
    }

    public static function compileCreateExtensionStateTablesSql(PDO $pdo): array
    {
        if (self::isFallbackDriver($pdo)) {
            return [
                'CREATE TABLE IF NOT EXISTS extension_state_revisions (
                    scope_key VARCHAR(191) NOT NULL PRIMARY KEY,
                    revision INTEGER NOT NULL DEFAULT 1,
                    updated_at DATETIME NOT NULL
                )',
                'CREATE TABLE IF NOT EXISTS extension_states (
                    scope_key VARCHAR(191) NOT NULL,
                    extension_id VARCHAR(191) NOT NULL,
                    enabled INTEGER NOT NULL DEFAULT 1,
                    updated_at DATETIME NOT NULL,
                    PRIMARY KEY (scope_key, extension_id)
                )',
                'CREATE INDEX IF NOT EXISTS idx_extension_states_ext ON extension_states(extension_id)',
            ];
        }

        return [
            'CREATE TABLE IF NOT EXISTS extension_state_revisions (
                scope_key VARCHAR(191) NOT NULL PRIMARY KEY,
                revision INT UNSIGNED NOT NULL DEFAULT 1,
                updated_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
            'CREATE TABLE IF NOT EXISTS extension_states (
                scope_key VARCHAR(191) NOT NULL,
                extension_id VARCHAR(191) NOT NULL,
                enabled TINYINT(1) NOT NULL DEFAULT 1,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (scope_key, extension_id),
                INDEX idx_extension_states_ext (extension_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        ];
    }

    public static function compileCreateExtensionMigrationsTableSql(PDO $pdo, string $tableName): string
    {
        if (self::isFallbackDriver($pdo)) {
            return 'CREATE TABLE IF NOT EXISTS ' . $tableName . ' (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                extension_id VARCHAR(100) NOT NULL,
                migration_class VARCHAR(255) NOT NULL UNIQUE,
                executed_at DATETIME NOT NULL
            )';
        }

        return 'CREATE TABLE IF NOT EXISTS ' . $tableName . ' (
            id INT AUTO_INCREMENT PRIMARY KEY,
            extension_id VARCHAR(100) NOT NULL,
            migration_class VARCHAR(255) NOT NULL UNIQUE,
            executed_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    }
}
