<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS failed_jobs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                queue VARCHAR(100) NOT NULL,
                payload TEXT NOT NULL,
                exception TEXT NOT NULL,
                failed_at VARCHAR(19) NOT NULL
            )");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS failed_jobs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                queue VARCHAR(100) NOT NULL,
                payload TEXT NOT NULL,
                exception TEXT NOT NULL,
                failed_at VARCHAR(19) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS failed_jobs");
    }
};
