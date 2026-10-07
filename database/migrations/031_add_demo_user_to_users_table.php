<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'users', 'demo_user', 'TINYINT NOT NULL DEFAULT 0');
    }

    public function down(object $pdo): void
    {
        if (!$this->hasColumn($pdo, 'users', 'demo_user')) {
            return;
        }

        $statement = $pdo->query('SELECT COUNT(*) FROM users WHERE demo_user <> 0');

        if ((int)$statement->fetchColumn() > 0) {
            throw new RuntimeException('database.migration.demo_user_data_present');
        }
    }
};
