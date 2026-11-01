<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Migrations;

use App\Database\Migration;
use PDO;

class CreateBlogTablesMigration extends Migration
{
    public function up(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $dialect = $this->dialect($pdo);
        $idDef = $dialect->autoIncrementPrimaryKeySql();
        $opts = $dialect->tableOptionsSql();

        $pdo->exec("CREATE TABLE IF NOT EXISTS blog_posts (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            author_id INTEGER NOT NULL,
            current_revision_id INTEGER NULL,
            published_revision_id INTEGER NULL,
            live_revision_id INTEGER NULL,
            slug VARCHAR(255) NOT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'draft',
            reading_time INTEGER NOT NULL DEFAULT 1,
            comment_status VARCHAR(32) NOT NULL DEFAULT 'open',
            view_count INTEGER NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            published_at DATETIME NULL,
            deleted_at DATETIME NULL
        ){$opts}");
        $this->addIndex($pdo, 'blog_posts', 'idx_blog_posts_tenant_slug', ['tenant_id', 'slug']);
        $this->addIndex($pdo, 'blog_posts', 'idx_blog_posts_status', ['status', 'published_at']);
        $this->addIndex($pdo, 'blog_posts', 'idx_blog_posts_author', ['author_id']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS blog_post_revisions (
            id {$idDef},
            post_id INTEGER NOT NULL,
            revision_number INTEGER NOT NULL DEFAULT 1,
            author_id INTEGER NOT NULL,
            reviewer_id INTEGER NULL,
            title VARCHAR(255) NOT NULL,
            excerpt TEXT NULL,
            content TEXT NOT NULL,
            cover_image_path VARCHAR(500) NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'draft',
            version INTEGER NOT NULL DEFAULT 1,
            is_ai_generated INTEGER NOT NULL DEFAULT 0,
            feedback_note TEXT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            reviewed_at DATETIME NULL
        ){$opts}");
        $this->addIndex($pdo, 'blog_post_revisions', 'idx_blog_rev_post', ['post_id', 'revision_number']);
        $this->addIndex($pdo, 'blog_post_revisions', 'idx_blog_rev_status', ['status']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS blog_categories (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            parent_id INTEGER NULL,
            name VARCHAR(150) NOT NULL,
            slug VARCHAR(150) NOT NULL,
            description TEXT NULL,
            color VARCHAR(32) NOT NULL DEFAULT '#6366f1',
            display_order INTEGER NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        ){$opts}");
        $this->addIndex($pdo, 'blog_categories', 'idx_blog_cat_tenant_slug', ['tenant_id', 'slug']);
        $this->addIndex($pdo, 'blog_categories', 'idx_blog_cat_parent', ['parent_id']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS blog_revision_categories (
            revision_id INTEGER NOT NULL,
            category_id INTEGER NOT NULL,
            PRIMARY KEY (revision_id, category_id)
        ){$opts}");
        $this->addIndex($pdo, 'blog_revision_categories', 'idx_blog_rev_cat_cat', ['category_id']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS blog_tags (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(100) NOT NULL,
            color VARCHAR(32) NOT NULL DEFAULT '#64748b',
            style VARCHAR(32) NOT NULL DEFAULT 'light',
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        ){$opts}");
        $this->addIndex($pdo, 'blog_tags', 'idx_blog_tag_tenant_slug', ['tenant_id', 'slug']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS blog_revision_tags (
            revision_id INTEGER NOT NULL,
            tag_id INTEGER NOT NULL,
            PRIMARY KEY (revision_id, tag_id)
        ){$opts}");
        $this->addIndex($pdo, 'blog_revision_tags', 'idx_blog_rev_tag_tag', ['tag_id']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS blog_media (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            author_id INTEGER NOT NULL,
            filename VARCHAR(255) NOT NULL,
            filepath VARCHAR(500) NOT NULL,
            file_size INTEGER NOT NULL DEFAULT 0,
            mime_type VARCHAR(100) NOT NULL,
            role VARCHAR(32) NOT NULL DEFAULT 'inline',
            checksum VARCHAR(64) NOT NULL,
            created_at DATETIME NOT NULL
        ){$opts}");
        $this->addIndex($pdo, 'blog_media', 'idx_blog_media_checksum', ['checksum']);
        $this->addIndex($pdo, 'blog_media', 'idx_blog_media_tenant', ['tenant_id']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS blog_revision_media (
            revision_id INTEGER NOT NULL,
            media_id INTEGER NOT NULL,
            PRIMARY KEY (revision_id, media_id)
        ){$opts}");
        $this->addIndex($pdo, 'blog_revision_media', 'idx_blog_rev_med_med', ['media_id']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS blog_comments (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            post_id INTEGER NOT NULL,
            parent_id INTEGER NULL,
            user_id INTEGER NULL,
            guest_name VARCHAR(100) NULL,
            guest_email VARCHAR(150) NULL,
            content TEXT NOT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'approved',
            is_anonymous INTEGER NOT NULL DEFAULT 0,
            ip_address VARCHAR(45) NULL,
            user_agent VARCHAR(255) NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        ){$opts}");
        $this->addIndex($pdo, 'blog_comments', 'idx_blog_comm_post', ['post_id', 'status', 'created_at']);
        $this->addIndex($pdo, 'blog_comments', 'idx_blog_comm_parent', ['parent_id']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS blog_slug_history (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            post_id INTEGER NULL,
            old_slug VARCHAR(255) NOT NULL,
            new_slug VARCHAR(255) NOT NULL,
            entity_type VARCHAR(32) NOT NULL DEFAULT 'post',
            created_at DATETIME NOT NULL
        ){$opts}");
        $this->addIndex($pdo, 'blog_slug_history', 'idx_blog_slug_hist_lookup', ['tenant_id', 'entity_type', 'old_slug']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS blog_post_daily_stats (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            post_id INTEGER NOT NULL,
            stat_date VARCHAR(10) NOT NULL,
            views_count INTEGER NOT NULL DEFAULT 0,
            unique_ips INTEGER NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            UNIQUE (tenant_id, post_id, stat_date)
        ){$opts}");
        $this->addIndex($pdo, 'blog_post_daily_stats', 'idx_blog_stat_date', ['stat_date']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS blog_settings (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            setting_key VARCHAR(100) NOT NULL,
            setting_value TEXT NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            UNIQUE (tenant_id, setting_key)
        ){$opts}");
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $this->dropTableIfExists($pdo, 'blog_settings');
        $this->dropTableIfExists($pdo, 'blog_post_daily_stats');
        $this->dropTableIfExists($pdo, 'blog_slug_history');
        $this->dropTableIfExists($pdo, 'blog_comments');
        $this->dropTableIfExists($pdo, 'blog_revision_media');
        $this->dropTableIfExists($pdo, 'blog_media');
        $this->dropTableIfExists($pdo, 'blog_revision_tags');
        $this->dropTableIfExists($pdo, 'blog_tags');
        $this->dropTableIfExists($pdo, 'blog_revision_categories');
        $this->dropTableIfExists($pdo, 'blog_categories');
        $this->dropTableIfExists($pdo, 'blog_post_revisions');
        $this->dropTableIfExists($pdo, 'blog_posts');
    }
}
