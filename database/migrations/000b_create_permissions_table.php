<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $driver = method_exists($pdo, 'getAttribute') ? $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) : 'sqlite';
        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS permissions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name VARCHAR(100) NOT NULL,
                slug VARCHAR(100) NOT NULL UNIQUE,
                description TEXT NULL,
                created_at VARCHAR(19) NOT NULL,
                updated_at VARCHAR(19) NOT NULL
            )");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS permissions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                slug VARCHAR(100) NOT NULL UNIQUE,
                description TEXT NULL,
                created_at VARCHAR(19) NOT NULL,
                updated_at VARCHAR(19) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS permissions");
    }
};
