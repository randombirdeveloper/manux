<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $driver = method_exists($pdo, 'getAttribute') ? $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) : 'sqlite';
        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS layout_revisions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                layout_id INT NOT NULL,
                version INT NOT NULL,
                data_json TEXT NOT NULL,
                author_id INT DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (layout_id) REFERENCES page_layouts(id) ON DELETE CASCADE
            )");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS layout_revisions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                layout_id INT NOT NULL,
                version INT NOT NULL,
                data_json TEXT NOT NULL,
                author_id INT DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (layout_id) REFERENCES page_layouts(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS layout_revisions");
    }
};
