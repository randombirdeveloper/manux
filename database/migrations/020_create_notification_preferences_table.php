<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $pk = ($driver === 'sqlite') ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';

        $pdo->exec("CREATE TABLE IF NOT EXISTS notification_preferences (
            id {$pk},
            user_id INT NOT NULL,
            email_notifications TINYINT NOT NULL DEFAULT 1,
            database_notifications TINYINT NOT NULL DEFAULT 1,
            broadcast_notifications TINYINT NOT NULL DEFAULT 1
        )");
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS notification_preferences");
    }
};
