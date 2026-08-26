<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username VARCHAR(100) NOT NULL UNIQUE,
                email VARCHAR(255) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                role_id INT NOT NULL DEFAULT 2,
                is_active TINYINT NOT NULL DEFAULT 1,
                demo_user TINYINT NOT NULL DEFAULT 0,
                two_factor_secret VARCHAR(255) NULL,
                created_at VARCHAR(19) NOT NULL,
                updated_at VARCHAR(19) NOT NULL,
                deleted_at VARCHAR(19) NULL,
                version INT NOT NULL DEFAULT 1
            )");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(100) NOT NULL UNIQUE,
                email VARCHAR(255) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                role_id INT NOT NULL DEFAULT 2,
                is_active TINYINT NOT NULL DEFAULT 1,
                demo_user TINYINT NOT NULL DEFAULT 0,
                two_factor_secret VARCHAR(255) NULL,
                created_at VARCHAR(19) NOT NULL,
                updated_at VARCHAR(19) NOT NULL,
                deleted_at VARCHAR(19) NULL,
                version INT NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS users");
    }
};
