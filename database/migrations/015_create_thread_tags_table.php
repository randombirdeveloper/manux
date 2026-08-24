<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS thread_tags (
            thread_id INT NOT NULL,
            tag_id INT NOT NULL,
            PRIMARY KEY (thread_id, tag_id)
        )");
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS thread_tags");
    }
};
