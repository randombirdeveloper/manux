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
        $dialect = $this->dialect($pdo);
        $idDef = $dialect->autoIncrementPrimaryKeySql();
        $opts = $dialect->tableOptionsSql();

        $pdo->exec("CREATE TABLE IF NOT EXISTS site_seo_settings (
            id {$idDef},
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
        ){$opts}");
        $this->addIndex($pdo, 'site_seo_settings', 'idx_site_seo_page', ['page_identifier']);
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $this->dropTableIfExists($pdo, 'site_seo_settings');
    }
}
