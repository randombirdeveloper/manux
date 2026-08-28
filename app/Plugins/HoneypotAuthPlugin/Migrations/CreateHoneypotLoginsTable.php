<?php

declare(strict_types=1);

namespace App\Plugins\HoneypotAuthPlugin\Migrations;

use App\Database\Migration;
use PDO;

class CreateHoneypotLoginsTable extends Migration
{
    public function up(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $driver = method_exists($pdo, 'getAttribute') ? $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) : 'sqlite';

        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS honeypot_login_attempts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username_attempted VARCHAR(255) NOT NULL,
                password_attempted VARCHAR(255) NOT NULL,
                ip_address VARCHAR(45) NOT NULL,
                user_agent TEXT NULL,
                created_at VARCHAR(19) NOT NULL
            )");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS honeypot_login_attempts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username_attempted VARCHAR(255) NOT NULL,
                password_attempted VARCHAR(255) NOT NULL,
                ip_address VARCHAR(45) NOT NULL,
                user_agent TEXT NULL,
                created_at VARCHAR(19) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $pdo->exec("DROP TABLE IF EXISTS honeypot_login_attempts");
    }
}
