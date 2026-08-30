<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $sqlBlocks = "CREATE TABLE IF NOT EXISTS `user_blocks` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `blocker_id` INTEGER NOT NULL,
            `blocked_id` INTEGER NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE (`blocker_id`, `blocked_id`)
        )";
        $pdo->exec($sqlBlocks);

        $sqlLimits = "CREATE TABLE IF NOT EXISTS `block_role_limits` (
            `role_id` INTEGER PRIMARY KEY,
            `max_blocks` INTEGER NOT NULL DEFAULT 50
        )";
        $pdo->exec($sqlLimits);
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `block_role_limits`");
        $pdo->exec("DROP TABLE IF EXISTS `user_blocks`");
    }
};
