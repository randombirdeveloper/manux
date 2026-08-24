<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS user_badges (
            user_id INT NOT NULL,
            badge_id INT NOT NULL,
            awarded_at VARCHAR(19) NOT NULL,
            PRIMARY KEY (user_id, badge_id)
        )");
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS user_badges");
    }
};
