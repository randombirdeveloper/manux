<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `thread_drafts` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `user_id` INTEGER NOT NULL,
            `category_id` INTEGER NULL,
            `title` VARCHAR(255) NULL,
            `content` TEXT NOT NULL,
            `draft_type` VARCHAR(20) NOT NULL DEFAULT 'thread',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE (`user_id`, `draft_type`, `category_id`)
        )";
        $pdo->exec($sql);
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `thread_drafts`");
    }
};
