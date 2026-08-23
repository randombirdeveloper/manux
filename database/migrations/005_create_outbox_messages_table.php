<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS outbox_messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                event_name VARCHAR(150) NOT NULL,
                payload TEXT NOT NULL,
                status VARCHAR(50) NOT NULL DEFAULT 'pending',
                created_at VARCHAR(19) NOT NULL,
                processed_at VARCHAR(19) NULL
            )");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS outbox_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                event_name VARCHAR(150) NOT NULL,
                payload TEXT NOT NULL,
                status VARCHAR(50) NOT NULL DEFAULT 'pending',
                created_at VARCHAR(19) NOT NULL,
                processed_at VARCHAR(19) NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS outbox_messages");
    }
};
