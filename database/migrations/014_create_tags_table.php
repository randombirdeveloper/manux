<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $pk = ($driver === 'sqlite') ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';

        $pdo->exec("CREATE TABLE IF NOT EXISTS tags (
            id {$pk},
            name VARCHAR(100) NOT NULL UNIQUE,
            slug VARCHAR(100) NOT NULL UNIQUE,
            color VARCHAR(20) NOT NULL DEFAULT '#3b82f6',
            icon VARCHAR(50) NOT NULL DEFAULT 'tag',
            thread_count INT NOT NULL DEFAULT 0,
            created_at VARCHAR(19) NOT NULL
        )");
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS tags");
    }
};
