<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $sqlReasons = "CREATE TABLE IF NOT EXISTS `warning_reasons` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `title` VARCHAR(255) NOT NULL,
            `points` INTEGER NOT NULL DEFAULT 10,
            `duration_days` INTEGER NOT NULL DEFAULT 30,
            `is_active` INTEGER NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        )";
        $pdo->exec($sqlReasons);

        $sqlWarnings = "CREATE TABLE IF NOT EXISTS `user_warnings` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `user_id` INTEGER NOT NULL,
            `moderator_id` INTEGER NOT NULL,
            `reason_id` INTEGER NULL,
            `custom_reason` TEXT NULL,
            `points` INTEGER NOT NULL,
            `expires_at` DATETIME NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'active',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        )";
        $pdo->exec($sqlWarnings);
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `user_warnings`");
        $pdo->exec("DROP TABLE IF EXISTS `warning_reasons`");
    }
};
