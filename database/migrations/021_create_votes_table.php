<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $pk = ($driver === 'sqlite') ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';

        $pdo->exec("CREATE TABLE IF NOT EXISTS votes (
            id {$pk},
            user_id INT NOT NULL,
            votable_type VARCHAR(50) NOT NULL,
            votable_id INT NOT NULL,
            value INT NOT NULL,
            created_at VARCHAR(19) NOT NULL
        )");
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS votes");
    }
};
