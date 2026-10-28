<?php

declare(strict_types=1);

namespace Marketplace\Database\Migrations;

use PDO;

final class CreateMarketplaceTables
{
    public function up(PDO $pdo): void
    {
        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $autoIncrement = $driver === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
        $bigint = $driver === 'sqlite' ? 'INTEGER' : 'BIGINT UNSIGNED';
        $text = 'TEXT';
        $json = $driver === 'sqlite' ? 'TEXT' : 'LONGTEXT';
        $boolean = $driver === 'sqlite' ? 'INTEGER' : 'TINYINT(1)';
        $timestamp = 'VARCHAR(64)';

        $statements = [
            "CREATE TABLE IF NOT EXISTS marketplace_users (
                id {$autoIncrement},
                email VARCHAR(191) NOT NULL UNIQUE,
                username VARCHAR(64) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                two_factor_secret VARCHAR(128) NULL,
                two_factor_enabled {$boolean} NOT NULL DEFAULT 0,
                status VARCHAR(32) NOT NULL DEFAULT 'active',
                created_at {$timestamp} NOT NULL,
                updated_at {$timestamp} NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS publisher_organizations (
                id {$autoIncrement},
                slug VARCHAR(64) NOT NULL UNIQUE,
                name VARCHAR(128) NOT NULL,
                description {$text} NULL,
                website_url VARCHAR(255) NULL,
                is_verified {$boolean} NOT NULL DEFAULT 0,
                is_suspended {$boolean} NOT NULL DEFAULT 0,
                created_at {$timestamp} NOT NULL,
                updated_at {$timestamp} NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS publisher_members (
                id {$autoIncrement},
                publisher_id {$bigint} NOT NULL,
                user_id {$bigint} NOT NULL,
                role VARCHAR(32) NOT NULL DEFAULT 'developer',
                created_at {$timestamp} NOT NULL,
                UNIQUE (publisher_id, user_id)
            )",
            "CREATE TABLE IF NOT EXISTS api_tokens (
                id {$autoIncrement},
                user_id {$bigint} NOT NULL,
                publisher_id {$bigint} NULL,
                token_hash VARCHAR(64) NOT NULL UNIQUE,
                name VARCHAR(64) NOT NULL,
                scopes {$json} NOT NULL,
                last_used_at {$timestamp} NULL,
                expires_at {$timestamp} NULL,
                revoked_at {$timestamp} NULL,
                created_at {$timestamp} NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS extensions (
                id {$autoIncrement},
                slug VARCHAR(64) NOT NULL UNIQUE,
                publisher_id {$bigint} NOT NULL,
                name VARCHAR(128) NOT NULL,
                description {$text} NOT NULL,
                category VARCHAR(64) NOT NULL DEFAULT 'general',
                repository_url VARCHAR(255) NOT NULL,
                visibility VARCHAR(32) NOT NULL DEFAULT 'public',
                status VARCHAR(32) NOT NULL DEFAULT 'active',
                created_at {$timestamp} NOT NULL,
                updated_at {$timestamp} NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS extension_versions (
                id {$autoIncrement},
                extension_id {$bigint} NOT NULL,
                version VARCHAR(32) NOT NULL,
                manifest {$json} NOT NULL,
                commit_sha VARCHAR(64) NOT NULL,
                artifact_url VARCHAR(255) NULL,
                digest VARCHAR(64) NULL,
                key_id VARCHAR(64) NULL,
                signature {$text} NULL,
                status VARCHAR(32) NOT NULL DEFAULT 'draft',
                yank_reason {$text} NULL,
                published_at {$timestamp} NULL,
                created_at {$timestamp} NOT NULL,
                updated_at {$timestamp} NOT NULL,
                UNIQUE (extension_id, version)
            )",
            "CREATE TABLE IF NOT EXISTS submissions (
                id {$autoIncrement},
                extension_version_id {$bigint} NOT NULL,
                submitter_id {$bigint} NOT NULL,
                build_recipe {$json} NOT NULL,
                status VARCHAR(32) NOT NULL DEFAULT 'queued',
                logs_uri VARCHAR(255) NULL,
                created_at {$timestamp} NOT NULL,
                updated_at {$timestamp} NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS submission_checks (
                id {$autoIncrement},
                submission_id {$bigint} NOT NULL,
                check_name VARCHAR(64) NOT NULL,
                status VARCHAR(32) NOT NULL,
                error_code VARCHAR(64) NULL,
                details {$json} NULL,
                created_at {$timestamp} NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS review_events (
                id {$autoIncrement},
                submission_id {$bigint} NOT NULL,
                reviewer_id {$bigint} NOT NULL,
                action VARCHAR(32) NOT NULL,
                notes {$text} NULL,
                created_at {$timestamp} NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS signing_keys (
                id {$autoIncrement},
                key_id VARCHAR(64) NOT NULL UNIQUE,
                public_key {$text} NOT NULL,
                is_active {$boolean} NOT NULL DEFAULT 1,
                revoked_at {$timestamp} NULL,
                created_at {$timestamp} NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS security_advisories (
                id {$autoIncrement},
                extension_id {$bigint} NOT NULL,
                affected_versions VARCHAR(128) NOT NULL,
                severity VARCHAR(32) NOT NULL,
                patched_version VARCHAR(32) NULL,
                summary VARCHAR(255) NOT NULL,
                description {$text} NOT NULL,
                published_at {$timestamp} NOT NULL,
                created_at {$timestamp} NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS download_events (
                id {$autoIncrement},
                extension_id {$bigint} NOT NULL,
                version_id {$bigint} NOT NULL,
                installed_client_uuid VARCHAR(64) NULL,
                ip_hash VARCHAR(64) NULL,
                user_agent VARCHAR(255) NULL,
                downloaded_at {$timestamp} NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS audit_logs (
                id {$autoIncrement},
                actor_type VARCHAR(32) NOT NULL,
                actor_id {$bigint} NOT NULL,
                resource_type VARCHAR(64) NOT NULL,
                resource_id VARCHAR(64) NOT NULL,
                action VARCHAR(64) NOT NULL,
                payload {$json} NULL,
                ip_address VARCHAR(45) NULL,
                created_at {$timestamp} NOT NULL
            )",
        ];

        foreach ($statements as $statement) {
            $pdo->exec($statement);
        }
    }

    public function down(PDO $pdo): void
    {
        $tables = [
            'audit_logs',
            'download_events',
            'security_advisories',
            'signing_keys',
            'review_events',
            'submission_checks',
            'submissions',
            'extension_versions',
            'extensions',
            'api_tokens',
            'publisher_members',
            'publisher_organizations',
            'marketplace_users',
        ];

        foreach ($tables as $table) {
            $pdo->exec("DROP TABLE IF EXISTS {$table}");
        }
    }
}
