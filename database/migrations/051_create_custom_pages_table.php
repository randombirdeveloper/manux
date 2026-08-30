<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `custom_pages` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `title` VARCHAR(255) NOT NULL,
            `slug` VARCHAR(150) NOT NULL UNIQUE,
            `content_json` TEXT NULL,
            `layout_data` TEXT NULL,
            `meta_title` VARCHAR(255) NULL,
            `meta_description` TEXT NULL,
            `meta_keywords` VARCHAR(255) NULL,
            `is_published` INTEGER NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        )";
        $pdo->exec($sql);
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `custom_pages`");
    }
};
