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
        $dialect = $this->dialect($pdo);
        $idDef = $dialect->autoIncrementPrimaryKeySql();
        $opts = $dialect->tableOptionsSql();

        $pdo->exec("CREATE TABLE IF NOT EXISTS media_items (
            id {$idDef},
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
            chapters DECIMAL(8,2) NULL,
            volumes INTEGER NULL,
            duration INTEGER NULL,
            average_score DECIMAL(4,2) NULL,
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
        ){$opts}");
        $this->addIndex($pdo, 'media_items', 'idx_media_items_tenant_type', ['tenant_id', 'type']);
        $this->addIndex($pdo, 'media_items', 'idx_media_items_mal', ['mal_id']);
        $this->addIndex($pdo, 'media_items', 'idx_media_items_kitsu', ['kitsu_id']);
        $this->addIndex($pdo, 'media_items', 'idx_media_items_mangadex', ['mangadex_id']);
        $this->addIndex($pdo, 'media_items', 'idx_media_items_mangaupdates', ['mangaupdates_id']);
        $this->addIndex($pdo, 'media_items', 'idx_media_items_pop', ['popularity']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS media_entries (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            user_id INTEGER NOT NULL,
            media_item_id INTEGER NOT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'plan_to_watch',
            score DECIMAL(4,2) NULL,
            progress_episodes INTEGER NOT NULL DEFAULT 0,
            progress_chapters DECIMAL(8,2) NOT NULL DEFAULT 0.00,
            progress_volumes INTEGER NOT NULL DEFAULT 0,
            start_date DATE NULL,
            finish_date DATE NULL,
            notes TEXT NULL,
            is_private INTEGER NOT NULL DEFAULT 0,
            rewatch_count INTEGER NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            UNIQUE(tenant_id, user_id, media_item_id)
        ){$opts}");
        $this->addIndex($pdo, 'media_entries', 'idx_media_entries_user_status', ['tenant_id', 'user_id', 'status']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS media_custom_lists (
            id {$idDef},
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
        ){$opts}");

        $pdo->exec("CREATE TABLE IF NOT EXISTS media_custom_list_items (
            id {$idDef},
            list_id INTEGER NOT NULL,
            media_item_id INTEGER NOT NULL,
            position INTEGER NOT NULL DEFAULT 0,
            notes TEXT NULL,
            created_at DATETIME NOT NULL,
            UNIQUE(list_id, media_item_id)
        ){$opts}");

        $pdo->exec("CREATE TABLE IF NOT EXISTS media_tier_templates (
            id {$idDef},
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
        ){$opts}");
        $this->addIndex($pdo, 'media_tier_templates', 'idx_media_tier_templates_status', ['status']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS media_tier_lists (
            id {$idDef},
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
        ){$opts}");
        $this->addIndex($pdo, 'media_tier_lists', 'idx_media_tier_lists_user', ['tenant_id', 'user_id']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS media_provider_cache (
            id {$idDef},
            provider VARCHAR(32) NOT NULL,
            provider_item_id VARCHAR(128) NOT NULL,
            media_type VARCHAR(32) NOT NULL,
            payload_json TEXT NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL,
            UNIQUE(provider, provider_item_id, media_type)
        ){$opts}");

        $pdo->exec("CREATE TABLE IF NOT EXISTS media_list_discovery_index (
            id {$idDef},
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
        ){$opts}");
        $this->addIndex($pdo, 'media_list_discovery_index', 'idx_mldi_discovery', ['tenant_id', 'visibility', 'list_kind', 'updated_at']);
        $this->addIndex($pdo, 'media_list_discovery_index', 'idx_mldi_owner', ['tenant_id', 'owner_user_id', 'updated_at']);
        $this->addIndex($pdo, 'media_list_discovery_index', 'idx_mldi_likes', ['tenant_id', 'visibility', 'like_count']);
        $this->addIndex($pdo, 'media_list_discovery_index', 'idx_mldi_entries', ['tenant_id', 'visibility', 'entries_count']);
        $this->addIndex($pdo, 'media_list_discovery_index', 'idx_mldi_created', ['tenant_id', 'visibility', 'created_at']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS media_list_likes (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            list_kind VARCHAR(32) NOT NULL,
            list_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            created_at DATETIME NOT NULL,
            UNIQUE(tenant_id, list_kind, list_id, user_id)
        ){$opts}");
        $this->addIndex($pdo, 'media_list_likes', 'idx_mll_list', ['tenant_id', 'list_kind', 'list_id']);
        $this->addIndex($pdo, 'media_list_likes', 'idx_mll_user', ['tenant_id', 'user_id', 'created_at']);
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $this->dropTableIfExists($pdo, 'media_list_likes');
        $this->dropTableIfExists($pdo, 'media_list_discovery_index');
        $this->dropTableIfExists($pdo, 'media_provider_cache');
        $this->dropTableIfExists($pdo, 'media_tier_lists');
        $this->dropTableIfExists($pdo, 'media_tier_templates');
        $this->dropTableIfExists($pdo, 'media_custom_list_items');
        $this->dropTableIfExists($pdo, 'media_custom_lists');
        $this->dropTableIfExists($pdo, 'media_entries');
        $this->dropTableIfExists($pdo, 'media_items');
    }
}
