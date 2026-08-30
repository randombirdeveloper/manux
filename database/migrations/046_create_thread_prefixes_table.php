<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `thread_prefixes` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `name` VARCHAR(100) NOT NULL,
            `slug` VARCHAR(120) NOT NULL DEFAULT '',
            `icon` VARCHAR(100) NULL,
            `bg_color` VARCHAR(50) NOT NULL DEFAULT '#6366F1',
            `text_color` VARCHAR(50) NOT NULL DEFAULT '#FFFFFF',
            `css_class` VARCHAR(100) NULL,
            `is_active` INTEGER NOT NULL DEFAULT 1,
            `auto_lock` INTEGER NOT NULL DEFAULT 0,
            `auto_pin` INTEGER NOT NULL DEFAULT 0,
            `order_num` INTEGER NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        )";
        $pdo->exec($sql);

        $sqlCat = "CREATE TABLE IF NOT EXISTS `thread_prefix_categories` (
            `prefix_id` INTEGER NOT NULL,
            `category_id` INTEGER NOT NULL,
            PRIMARY KEY (`prefix_id`, `category_id`)
        )";
        $pdo->exec($sqlCat);

        $sqlRoles = "CREATE TABLE IF NOT EXISTS `thread_prefix_roles` (
            `prefix_id` INTEGER NOT NULL,
            `role_id` INTEGER NOT NULL,
            PRIMARY KEY (`prefix_id`, `role_id`)
        )";
        $pdo->exec($sqlRoles);

        try {
            $pdo->exec("ALTER TABLE `threads` ADD COLUMN `prefix_id` INTEGER NULL");
        } catch (\Throwable $e) {
        }
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `thread_prefix_roles`");
        $pdo->exec("DROP TABLE IF EXISTS `thread_prefix_categories`");
        $pdo->exec("DROP TABLE IF EXISTS `thread_prefixes`");
    }
};
