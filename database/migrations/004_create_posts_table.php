<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS posts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                thread_id INT NOT NULL,
                user_id INT NOT NULL,
                content TEXT NOT NULL,
                is_solution TINYINT NOT NULL DEFAULT 0,
                created_at VARCHAR(19) NOT NULL,
                updated_at VARCHAR(19) NOT NULL,
                deleted_at VARCHAR(19) NULL
            )");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS posts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                thread_id INT NOT NULL,
                user_id INT NOT NULL,
                content TEXT NOT NULL,
                is_solution TINYINT NOT NULL DEFAULT 0,
                created_at VARCHAR(19) NOT NULL,
                updated_at VARCHAR(19) NOT NULL,
                deleted_at VARCHAR(19) NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS posts");
    }
};
