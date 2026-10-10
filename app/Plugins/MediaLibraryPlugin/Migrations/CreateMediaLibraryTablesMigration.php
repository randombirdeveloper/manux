<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Migrations;

use App\Database\Migration;
use PDO;

class CreateMediaLibraryTablesMigration extends Migration
{
    public function up(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $driver = $this->driver($pdo);

        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS media_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                type VARCHAR(32) NOT NULL,
                format VARCHAR(32) NOT NULL DEFAULT 'tv',
                status VARCHAR(32) NOT NULL DEFAULT 'finished',
                season VARCHAR(16) NULL,
                season_year INTEGER NULL,
                title_romaji VARCHAR(255) NOT NULL,
                title_english VARCHAR(255) NULL,
                title_native VARCHAR(255) NULL,
                synopsis TEXT NULL,
                cover_image VARCHAR(500) NULL,
                banner_image VARCHAR(500) NULL,
                episodes INTEGER NULL,
                chapters REAL NULL,
                volumes INTEGER NULL,
                duration INTEGER NULL,
                average_score REAL NULL,
                popularity INTEGER NOT NULL DEFAULT 0,
                is_adult INTEGER NOT NULL DEFAULT 0,
                mal_id INTEGER NULL,
                kitsu_id VARCHAR(64) NULL,
                mangadex_id VARCHAR(64) NULL,
                mangaupdates_id VARCHAR(64) NULL,
                anilist_id INTEGER NULL,
                extra_meta TEXT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_media_items_tenant_type ON media_items (tenant_id, type)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_media_items_mal ON media_items (mal_id)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_media_items_kitsu ON media_items (kitsu_id)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_media_items_mangadex ON media_items (mangadex_id)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_media_items_mangaupdates ON media_items (mangaupdates_id)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_media_items_pop ON media_items (popularity)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS media_entries (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                user_id INTEGER NOT NULL,
                media_item_id INTEGER NOT NULL,
                status VARCHAR(32) NOT NULL DEFAULT 'plan_to_watch',
                score REAL NULL,
                progress_episodes INTEGER NOT NULL DEFAULT 0,
                progress_chapters REAL NOT NULL DEFAULT 0.00,
                progress_volumes INTEGER NOT NULL DEFAULT 0,
                start_date DATE NULL,
                finish_date DATE NULL,
                notes TEXT NULL,
                is_private INTEGER NOT NULL DEFAULT 0,
                rewatch_count INTEGER NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE(tenant_id, user_id, media_item_id)
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_media_entries_user_status ON media_entries (tenant_id, user_id, status)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS media_custom_lists (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                user_id INTEGER NOT NULL,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL,
                description TEXT NULL,
                visibility VARCHAR(32) NOT NULL DEFAULT 'public',
                cover_image_path VARCHAR(500) NULL,
                cover_entry_id INTEGER NULL,
                is_ranked INTEGER NOT NULL DEFAULT 0,
                entries_count INTEGER NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE(tenant_id, user_id, slug)
            )");

            $pdo->exec("CREATE TABLE IF NOT EXISTS media_custom_list_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                list_id INTEGER NOT NULL,
                media_item_id INTEGER NOT NULL,
                position INTEGER NOT NULL DEFAULT 0,
                notes TEXT NULL,
                created_at DATETIME NOT NULL,
                UNIQUE(list_id, media_item_id)
            )");

            $pdo->exec("CREATE TABLE IF NOT EXISTS media_tier_templates (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NULL DEFAULT 'default',
                created_by INTEGER NOT NULL,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL,
                description TEXT NULL,
                category VARCHAR(64) NOT NULL DEFAULT 'anime',
                default_tiers_json TEXT NOT NULL,
                entry_pool_json TEXT NOT NULL,
                status VARCHAR(32) NOT NULL DEFAULT 'draft',
                approved_by INTEGER NULL,
                approved_at DATETIME NULL,
                rejection_reason TEXT NULL,
                usage_count INTEGER NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_media_tier_templates_status ON media_tier_templates (status)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS media_tier_lists (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                user_id INTEGER NOT NULL,
                template_id INTEGER NULL,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL,
                description TEXT NULL,
                visibility VARCHAR(32) NOT NULL DEFAULT 'public',
                cover_image_path VARCHAR(500) NULL,
                cover_entry_id INTEGER NULL,
                tiers_json TEXT NOT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_media_tier_lists_user ON media_tier_lists (tenant_id, user_id)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS media_provider_cache (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                provider VARCHAR(32) NOT NULL,
                provider_item_id VARCHAR(128) NOT NULL,
                media_type VARCHAR(32) NOT NULL,
                payload_json TEXT NOT NULL,
                expires_at DATETIME NOT NULL,
                created_at DATETIME NOT NULL,
                UNIQUE(provider, provider_item_id, media_type)
            )");

            $pdo->exec("CREATE TABLE IF NOT EXISTS media_list_discovery_index (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                list_kind VARCHAR(32) NOT NULL,
                list_id INTEGER NOT NULL,
                owner_user_id INTEGER NOT NULL,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL,
                description TEXT NULL,
                visibility VARCHAR(32) NOT NULL DEFAULT 'public',
                cover_image_path VARCHAR(500) NULL,
                cover_entry_id INTEGER NULL,
                entries_count INTEGER NOT NULL DEFAULT 0,
                anime_count INTEGER NOT NULL DEFAULT 0,
                manga_count INTEGER NOT NULL DEFAULT 0,
                like_count INTEGER NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE(tenant_id, list_kind, list_id)
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_mldi_discovery ON media_list_discovery_index (tenant_id, visibility, list_kind, updated_at)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_mldi_owner ON media_list_discovery_index (tenant_id, owner_user_id, updated_at)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_mldi_likes ON media_list_discovery_index (tenant_id, visibility, like_count)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_mldi_entries ON media_list_discovery_index (tenant_id, visibility, entries_count)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_mldi_created ON media_list_discovery_index (tenant_id, visibility, created_at)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS media_list_likes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                list_kind VARCHAR(32) NOT NULL,
                list_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                created_at DATETIME NOT NULL,
                UNIQUE(tenant_id, list_kind, list_id, user_id)
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_mll_list ON media_list_likes (tenant_id, list_kind, list_id)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_mll_user ON media_list_likes (tenant_id, user_id, created_at)");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS media_items (
                id INT AUTO_INCREMENT PRIMARY KEY,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                type VARCHAR(32) NOT NULL,
                format VARCHAR(32) NOT NULL DEFAULT 'tv',
                status VARCHAR(32) NOT NULL DEFAULT 'finished',
                season VARCHAR(16) NULL,
                season_year INT NULL,
                title_romaji VARCHAR(255) NOT NULL,
                title_english VARCHAR(255) NULL,
                title_native VARCHAR(255) NULL,
                synopsis TEXT NULL,
                cover_image VARCHAR(500) NULL,
                banner_image VARCHAR(500) NULL,
                episodes INT NULL,
                chapters DECIMAL(8,2) NULL,
                volumes INT NULL,
                duration INT NULL,
                average_score DECIMAL(4,2) NULL,
                popularity INT NOT NULL DEFAULT 0,
                is_adult TINYINT(1) NOT NULL DEFAULT 0,
                mal_id INT NULL,
                kitsu_id VARCHAR(64) NULL,
                mangadex_id VARCHAR(64) NULL,
                mangaupdates_id VARCHAR(64) NULL,
                anilist_id INT NULL,
                extra_meta LONGTEXT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                INDEX idx_media_items_tenant_type (tenant_id, type),
                INDEX idx_media_items_mal (mal_id),
                INDEX idx_media_items_kitsu (kitsu_id),
                INDEX idx_media_items_mangadex (mangadex_id),
                INDEX idx_media_items_mangaupdates (mangaupdates_id),
                INDEX idx_media_items_pop (popularity)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS media_entries (
                id INT AUTO_INCREMENT PRIMARY KEY,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                user_id INT NOT NULL,
                media_item_id INT NOT NULL,
                status VARCHAR(32) NOT NULL DEFAULT 'plan_to_watch',
                score DECIMAL(4,2) NULL,
                progress_episodes INT NOT NULL DEFAULT 0,
                progress_chapters DECIMAL(8,2) NOT NULL DEFAULT 0.00,
                progress_volumes INT NOT NULL DEFAULT 0,
                start_date DATE NULL,
                finish_date DATE NULL,
                notes TEXT NULL,
                is_private TINYINT(1) NOT NULL DEFAULT 0,
                rewatch_count INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE KEY uq_media_entries_user_media (tenant_id, user_id, media_item_id),
                INDEX idx_media_entries_user_status (tenant_id, user_id, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS media_custom_lists (
                id INT AUTO_INCREMENT PRIMARY KEY,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                user_id INT NOT NULL,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL,
                description TEXT NULL,
                visibility VARCHAR(32) NOT NULL DEFAULT 'public',
                cover_image_path VARCHAR(500) NULL,
                cover_entry_id INT NULL,
                is_ranked TINYINT(1) NOT NULL DEFAULT 0,
                entries_count INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE KEY uq_media_lists_user_slug (tenant_id, user_id, slug)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS media_custom_list_items (
                id INT AUTO_INCREMENT PRIMARY KEY,
                list_id INT NOT NULL,
                media_item_id INT NOT NULL,
                position INT NOT NULL DEFAULT 0,
                notes TEXT NULL,
                created_at DATETIME NOT NULL,
                UNIQUE KEY uq_media_list_items (list_id, media_item_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS media_tier_templates (
                id INT AUTO_INCREMENT PRIMARY KEY,
                tenant_id VARCHAR(64) NULL DEFAULT 'default',
                created_by INT NOT NULL,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL,
                description TEXT NULL,
                category VARCHAR(64) NOT NULL DEFAULT 'anime',
                default_tiers_json LONGTEXT NOT NULL,
                entry_pool_json LONGTEXT NOT NULL,
                status VARCHAR(32) NOT NULL DEFAULT 'draft',
                approved_by INT NULL,
                approved_at DATETIME NULL,
                rejection_reason TEXT NULL,
                usage_count INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                INDEX idx_media_tier_templates_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS media_tier_lists (
                id INT AUTO_INCREMENT PRIMARY KEY,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                user_id INT NOT NULL,
                template_id INT NULL,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL,
                description TEXT NULL,
                visibility VARCHAR(32) NOT NULL DEFAULT 'public',
                cover_image_path VARCHAR(500) NULL,
                cover_entry_id INT NULL,
                tiers_json LONGTEXT NOT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                INDEX idx_media_tier_lists_user (tenant_id, user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS media_provider_cache (
                id INT AUTO_INCREMENT PRIMARY KEY,
                provider VARCHAR(32) NOT NULL,
                provider_item_id VARCHAR(128) NOT NULL,
                media_type VARCHAR(32) NOT NULL,
                payload_json LONGTEXT NOT NULL,
                expires_at DATETIME NOT NULL,
                created_at DATETIME NOT NULL,
                UNIQUE KEY uq_media_provider_cache (provider, provider_item_id, media_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS media_list_discovery_index (
                id INT AUTO_INCREMENT PRIMARY KEY,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                list_kind VARCHAR(32) NOT NULL,
                list_id INT NOT NULL,
                owner_user_id INT NOT NULL,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL,
                description TEXT NULL,
                visibility VARCHAR(32) NOT NULL DEFAULT 'public',
                cover_image_path VARCHAR(500) NULL,
                cover_entry_id INT NULL,
                entries_count INT NOT NULL DEFAULT 0,
                anime_count INT NOT NULL DEFAULT 0,
                manga_count INT NOT NULL DEFAULT 0,
                like_count INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE KEY uq_mldi_item (tenant_id, list_kind, list_id),
                INDEX idx_mldi_discovery (tenant_id, visibility, list_kind, updated_at),
                INDEX idx_mldi_owner (tenant_id, owner_user_id, updated_at),
                INDEX idx_mldi_likes (tenant_id, visibility, like_count),
                INDEX idx_mldi_entries (tenant_id, visibility, entries_count),
                INDEX idx_mldi_created (tenant_id, visibility, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS media_list_likes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                list_kind VARCHAR(32) NOT NULL,
                list_id INT NOT NULL,
                user_id INT NOT NULL,
                created_at DATETIME NOT NULL,
                UNIQUE KEY uq_mll_item_user (tenant_id, list_kind, list_id, user_id),
                INDEX idx_mll_list (tenant_id, list_kind, list_id),
                INDEX idx_mll_user (tenant_id, user_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $pdo->exec("DROP TABLE IF EXISTS media_list_likes");
        $pdo->exec("DROP TABLE IF EXISTS media_list_discovery_index");
        $pdo->exec("DROP TABLE IF EXISTS media_provider_cache");
        $pdo->exec("DROP TABLE IF EXISTS media_tier_lists");
        $pdo->exec("DROP TABLE IF EXISTS media_tier_templates");
        $pdo->exec("DROP TABLE IF EXISTS media_custom_list_items");
        $pdo->exec("DROP TABLE IF EXISTS media_custom_lists");
        $pdo->exec("DROP TABLE IF EXISTS media_entries");
        $pdo->exec("DROP TABLE IF EXISTS media_items");
    }
}
