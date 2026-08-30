<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `avatar_frames` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `name` VARCHAR(100) NOT NULL,
            `asset_path` VARCHAR(255) NOT NULL,
            `css_class` VARCHAR(100) NULL,
            `min_reputation` INTEGER NOT NULL DEFAULT 0,
            `role_id` INTEGER NULL,
            `is_active` INTEGER NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        )";
        $pdo->exec($sql);

        try {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `banner_url` VARCHAR(255) NULL");
        } catch (\Throwable $e) {
        }

        try {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `avatar_frame_id` INTEGER NULL");
        } catch (\Throwable $e) {
        }
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `avatar_frames`");
    }
};
