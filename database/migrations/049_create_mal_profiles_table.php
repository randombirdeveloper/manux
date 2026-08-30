<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `mal_user_profiles` (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `user_id` INTEGER NOT NULL UNIQUE,
            `mal_username` VARCHAR(100) NOT NULL,
            `anime_count` INTEGER NOT NULL DEFAULT 0,
            `manga_count` INTEGER NOT NULL DEFAULT 0,
            `mean_score` REAL NOT NULL DEFAULT 0.0,
            `days_watched` REAL NOT NULL DEFAULT 0.0,
            `stats_json` TEXT NULL,
            `favorites_json` TEXT NULL,
            `last_synced_at` DATETIME NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        )";
        $pdo->exec($sql);
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `mal_user_profiles`");
    }
};
