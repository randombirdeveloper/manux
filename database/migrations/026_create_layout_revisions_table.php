<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS layout_revisions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            layout_id INT NOT NULL,
            version INT NOT NULL,
            data_json TEXT NOT NULL,
            author_id INT DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (layout_id) REFERENCES page_layouts(id) ON DELETE CASCADE
        )");
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS layout_revisions");
    }
};
