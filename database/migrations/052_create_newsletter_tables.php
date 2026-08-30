<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $sqlSubs = "CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `email` VARCHAR(255) NOT NULL UNIQUE,
            `name` VARCHAR(100) NULL,
            `token` VARCHAR(64) NOT NULL,
            `is_active` INTEGER NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        )";
        $pdo->exec($sqlSubs);

        $sqlCampaigns = "CREATE TABLE IF NOT EXISTS `newsletter_campaigns` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `subject` VARCHAR(255) NOT NULL,
            `content` TEXT NOT NULL,
            `target_audience` VARCHAR(50) NOT NULL DEFAULT 'all',
            `target_role_id` INTEGER NULL,
            `total_recipients` INTEGER NOT NULL DEFAULT 0,
            `sent_count` INTEGER NOT NULL DEFAULT 0,
            `status` VARCHAR(20) NOT NULL DEFAULT 'completed',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        )";
        $pdo->exec($sqlCampaigns);
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `newsletter_campaigns`");
        $pdo->exec("DROP TABLE IF EXISTS `newsletter_subscribers`");
    }
};
