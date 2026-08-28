<?php

declare(strict_types=1);

namespace App\Plugins\SiteSeoPlugin\Migrations;

use App\Database\Migration;
use PDO;

class CreateSiteSeoSettingsTable extends Migration
{
    public function up(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $driver = $this->driver($pdo);

        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS site_seo_settings (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                page_identifier VARCHAR(100) NOT NULL UNIQUE,
                meta_title VARCHAR(255) NULL,
                meta_description TEXT NULL,
                meta_keywords VARCHAR(500) NULL,
                og_title VARCHAR(255) NULL,
                og_description TEXT NULL,
                og_image VARCHAR(500) NULL,
                og_type VARCHAR(100) NOT NULL DEFAULT 'website',
                twitter_card VARCHAR(50) NOT NULL DEFAULT 'summary_large_image',
                canonical_url VARCHAR(500) NULL,
                robots VARCHAR(100) NOT NULL DEFAULT 'index, follow',
                structured_data TEXT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_site_seo_page ON site_seo_settings (page_identifier)");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS site_seo_settings (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                page_identifier VARCHAR(100) NOT NULL UNIQUE,
                meta_title VARCHAR(255) NULL,
                meta_description TEXT NULL,
                meta_keywords VARCHAR(500) NULL,
                og_title VARCHAR(255) NULL,
                og_description TEXT NULL,
                og_image VARCHAR(500) NULL,
                og_type VARCHAR(100) NOT NULL DEFAULT 'website',
                twitter_card VARCHAR(50) NOT NULL DEFAULT 'summary_large_image',
                canonical_url VARCHAR(500) NULL,
                robots VARCHAR(100) NOT NULL DEFAULT 'index, follow',
                structured_data TEXT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                INDEX idx_site_seo_page (page_identifier)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $pdo->exec("DROP TABLE IF EXISTS site_seo_settings");
    }
}
