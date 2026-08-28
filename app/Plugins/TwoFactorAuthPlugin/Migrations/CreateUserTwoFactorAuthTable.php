<?php

declare(strict_types=1);

namespace App\Plugins\TwoFactorAuthPlugin\Migrations;

use App\Database\Migration;
use PDO;

class CreateUserTwoFactorAuthTable extends Migration
{
    public function up(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $driver = $this->driver($pdo);

        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS user_two_factor_auth (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL UNIQUE,
                secret VARCHAR(255) NOT NULL,
                recovery_codes TEXT NULL,
                is_enabled INTEGER NOT NULL DEFAULT 0,
                confirmed_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_user_2fa_user_id ON user_two_factor_auth (user_id)");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS user_two_factor_auth (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL UNIQUE,
                secret VARCHAR(255) NOT NULL,
                recovery_codes TEXT NULL,
                is_enabled TINYINT(1) NOT NULL DEFAULT 0,
                confirmed_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                INDEX idx_user_2fa_user_id (user_id),
                CONSTRAINT fk_user_2fa_user_id FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $pdo->exec("DROP TABLE IF EXISTS user_two_factor_auth");
    }
}
