<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $pk = ($driver === 'sqlite') ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';

        $pdo->exec("CREATE TABLE IF NOT EXISTS polls (
            id {$pk},
            thread_id INT NOT NULL,
            question VARCHAR(255) NOT NULL,
            is_multiple_choice TINYINT NOT NULL DEFAULT 0,
            is_closed TINYINT NOT NULL DEFAULT 0,
            expires_at VARCHAR(19) NULL,
            created_at VARCHAR(19) NOT NULL
        )");
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS polls");
    }
};
