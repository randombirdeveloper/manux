<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS thread_subscriptions (
            user_id INT NOT NULL,
            thread_id INT NOT NULL,
            created_at VARCHAR(19) NOT NULL,
            PRIMARY KEY (user_id, thread_id)
        )");
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS thread_subscriptions");
    }
};
