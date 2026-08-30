<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `attachments` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `thread_id` INTEGER NULL,
            `post_id` INTEGER NULL,
            `user_id` INTEGER NOT NULL,
            `file_name` VARCHAR(255) NOT NULL,
            `file_path` VARCHAR(255) NOT NULL,
            `file_size` INTEGER NOT NULL,
            `mime_type` VARCHAR(100) NOT NULL,
            `file_hash` VARCHAR(64) NOT NULL,
            `download_count` INTEGER NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        )";
        $pdo->exec($sql);
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `attachments`");
    }
};
