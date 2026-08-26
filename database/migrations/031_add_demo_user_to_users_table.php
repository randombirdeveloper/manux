<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        try {
            $pdo->exec("ALTER TABLE users ADD COLUMN demo_user TINYINT NOT NULL DEFAULT 0");
        } catch (\Throwable) {
            // Ignore if column already exists
        }
    }

    public function down(object $pdo): void
    {
        // No-op for safety
    }
};
