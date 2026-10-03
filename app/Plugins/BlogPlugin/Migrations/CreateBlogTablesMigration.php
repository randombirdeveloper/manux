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
        $driver = $this->driver($pdo);

        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_posts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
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
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_blog_posts_tenant_slug ON blog_posts (tenant_id, slug)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_blog_posts_status ON blog_posts (status, published_at)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_blog_posts_author ON blog_posts (author_id)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_post_revisions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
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
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_blog_rev_post ON blog_post_revisions (post_id, revision_number)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_blog_rev_status ON blog_post_revisions (status)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_categories (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                parent_id INTEGER NULL,
                name VARCHAR(150) NOT NULL,
                slug VARCHAR(150) NOT NULL,
                description TEXT NULL,
                color VARCHAR(32) NOT NULL DEFAULT '#6366f1',
                display_order INTEGER NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_blog_cat_tenant_slug ON blog_categories (tenant_id, slug)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_blog_cat_parent ON blog_categories (parent_id)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_revision_categories (
                revision_id INTEGER NOT NULL,
                category_id INTEGER NOT NULL,
                PRIMARY KEY (revision_id, category_id)
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_blog_rev_cat_cat ON blog_revision_categories (category_id)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_tags (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                name VARCHAR(100) NOT NULL,
                slug VARCHAR(100) NOT NULL,
                color VARCHAR(32) NOT NULL DEFAULT '#64748b',
                style VARCHAR(32) NOT NULL DEFAULT 'light',
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_blog_tag_tenant_slug ON blog_tags (tenant_id, slug)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_revision_tags (
                revision_id INTEGER NOT NULL,
                tag_id INTEGER NOT NULL,
                PRIMARY KEY (revision_id, tag_id)
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_blog_rev_tag_tag ON blog_revision_tags (tag_id)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_media (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                author_id INTEGER NOT NULL,
                filename VARCHAR(255) NOT NULL,
                filepath VARCHAR(500) NOT NULL,
                file_size INTEGER NOT NULL DEFAULT 0,
                mime_type VARCHAR(100) NOT NULL,
                role VARCHAR(32) NOT NULL DEFAULT 'inline',
                checksum VARCHAR(64) NOT NULL,
                created_at DATETIME NOT NULL
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_blog_media_checksum ON blog_media (checksum)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_blog_media_tenant ON blog_media (tenant_id)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_revision_media (
                revision_id INTEGER NOT NULL,
                media_id INTEGER NOT NULL,
                PRIMARY KEY (revision_id, media_id)
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_blog_rev_med_med ON blog_revision_media (media_id)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_comments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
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
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_blog_comm_post ON blog_comments (post_id, status, created_at)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_blog_comm_parent ON blog_comments (parent_id)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_slug_history (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                post_id INTEGER NULL,
                old_slug VARCHAR(255) NOT NULL,
                new_slug VARCHAR(255) NOT NULL,
                entity_type VARCHAR(32) NOT NULL DEFAULT 'post',
                created_at DATETIME NOT NULL
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_blog_slug_hist_lookup ON blog_slug_history (tenant_id, entity_type, old_slug)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_post_daily_stats (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                post_id INTEGER NOT NULL,
                stat_date VARCHAR(10) NOT NULL,
                views_count INTEGER NOT NULL DEFAULT 0,
                unique_ips INTEGER NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE (tenant_id, post_id, stat_date)
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_blog_stat_date ON blog_post_daily_stats (stat_date)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_settings (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                setting_key VARCHAR(100) NOT NULL,
                setting_value TEXT NOT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE (tenant_id, setting_key)
            )");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_posts (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                author_id BIGINT UNSIGNED NOT NULL,
                current_revision_id BIGINT UNSIGNED NULL,
                published_revision_id BIGINT UNSIGNED NULL,
                live_revision_id BIGINT UNSIGNED NULL,
                slug VARCHAR(255) NOT NULL,
                status VARCHAR(32) NOT NULL DEFAULT 'draft',
                reading_time INT NOT NULL DEFAULT 1,
                comment_status VARCHAR(32) NOT NULL DEFAULT 'open',
                view_count INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                published_at DATETIME NULL,
                deleted_at DATETIME NULL,
                INDEX idx_blog_posts_tenant_slug (tenant_id, slug),
                INDEX idx_blog_posts_status (status, published_at),
                INDEX idx_blog_posts_author (author_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_post_revisions (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                post_id BIGINT UNSIGNED NOT NULL,
                revision_number INT NOT NULL DEFAULT 1,
                author_id BIGINT UNSIGNED NOT NULL,
                reviewer_id BIGINT UNSIGNED NULL,
                title VARCHAR(255) NOT NULL,
                excerpt TEXT NULL,
                content MEDIUMTEXT NOT NULL,
                cover_image_path VARCHAR(500) NULL,
                status VARCHAR(32) NOT NULL DEFAULT 'draft',
                version INT NOT NULL DEFAULT 1,
                is_ai_generated TINYINT(1) NOT NULL DEFAULT 0,
                feedback_note TEXT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                reviewed_at DATETIME NULL,
                INDEX idx_blog_rev_post (post_id, revision_number),
                INDEX idx_blog_rev_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_categories (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                parent_id BIGINT UNSIGNED NULL,
                name VARCHAR(150) NOT NULL,
                slug VARCHAR(150) NOT NULL,
                description TEXT NULL,
                color VARCHAR(32) NOT NULL DEFAULT '#6366f1',
                display_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                INDEX idx_blog_cat_tenant_slug (tenant_id, slug),
                INDEX idx_blog_cat_parent (parent_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_revision_categories (
                revision_id BIGINT UNSIGNED NOT NULL,
                category_id BIGINT UNSIGNED NOT NULL,
                PRIMARY KEY (revision_id, category_id),
                INDEX idx_blog_rev_cat_cat (category_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_tags (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                name VARCHAR(100) NOT NULL,
                slug VARCHAR(100) NOT NULL,
                color VARCHAR(32) NOT NULL DEFAULT '#64748b',
                style VARCHAR(32) NOT NULL DEFAULT 'light',
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                INDEX idx_blog_tag_tenant_slug (tenant_id, slug)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_revision_tags (
                revision_id BIGINT UNSIGNED NOT NULL,
                tag_id BIGINT UNSIGNED NOT NULL,
                PRIMARY KEY (revision_id, tag_id),
                INDEX idx_blog_rev_tag_tag (tag_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_media (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                author_id BIGINT UNSIGNED NOT NULL,
                filename VARCHAR(255) NOT NULL,
                filepath VARCHAR(500) NOT NULL,
                file_size INT NOT NULL DEFAULT 0,
                mime_type VARCHAR(100) NOT NULL,
                role VARCHAR(32) NOT NULL DEFAULT 'inline',
                checksum VARCHAR(64) NOT NULL,
                created_at DATETIME NOT NULL,
                INDEX idx_blog_media_checksum (checksum),
                INDEX idx_blog_media_tenant (tenant_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_revision_media (
                revision_id BIGINT UNSIGNED NOT NULL,
                media_id BIGINT UNSIGNED NOT NULL,
                PRIMARY KEY (revision_id, media_id),
                INDEX idx_blog_rev_med_med (media_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_comments (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                post_id BIGINT UNSIGNED NOT NULL,
                parent_id BIGINT UNSIGNED NULL,
                user_id BIGINT UNSIGNED NULL,
                guest_name VARCHAR(100) NULL,
                guest_email VARCHAR(150) NULL,
                content TEXT NOT NULL,
                status VARCHAR(32) NOT NULL DEFAULT 'approved',
                is_anonymous TINYINT(1) NOT NULL DEFAULT 0,
                ip_address VARCHAR(45) NULL,
                user_agent VARCHAR(255) NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                INDEX idx_blog_comm_post (post_id, status, created_at),
                INDEX idx_blog_comm_parent (parent_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_slug_history (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                post_id BIGINT UNSIGNED NULL,
                old_slug VARCHAR(255) NOT NULL,
                new_slug VARCHAR(255) NOT NULL,
                entity_type VARCHAR(32) NOT NULL DEFAULT 'post',
                created_at DATETIME NOT NULL,
                INDEX idx_blog_slug_hist_lookup (tenant_id, entity_type, old_slug)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_post_daily_stats (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                post_id BIGINT UNSIGNED NOT NULL,
                stat_date VARCHAR(10) NOT NULL,
                views_count INT NOT NULL DEFAULT 0,
                unique_ips INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE KEY idx_blog_stat_unique (tenant_id, post_id, stat_date),
                INDEX idx_blog_stat_date (stat_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS blog_settings (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                setting_key VARCHAR(100) NOT NULL,
                setting_value TEXT NOT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE KEY idx_blog_settings_unique (tenant_id, setting_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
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
