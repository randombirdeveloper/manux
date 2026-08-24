<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            try {
                $pdo->exec("ALTER TABLE categories ADD COLUMN icon VARCHAR(255) NULL");
            } catch (Throwable) {}
            try {
                $pdo->exec("ALTER TABLE categories ADD COLUMN icon_type VARCHAR(50) DEFAULT 'emoji'");
            } catch (Throwable) {}
            try {
                $pdo->exec("ALTER TABLE categories ADD COLUMN layout_type VARCHAR(50) DEFAULT 'large'");
            } catch (Throwable) {}
            try {
                $pdo->exec("ALTER TABLE categories ADD COLUMN order_position INT DEFAULT 0");
            } catch (Throwable) {}
        } else {
            try {
                $pdo->exec("ALTER TABLE categories ADD COLUMN icon VARCHAR(255) NULL");
            } catch (Throwable) {}
            try {
                $pdo->exec("ALTER TABLE categories ADD COLUMN icon_type VARCHAR(50) DEFAULT 'emoji'");
            } catch (Throwable) {}
            try {
                $pdo->exec("ALTER TABLE categories ADD COLUMN layout_type VARCHAR(50) DEFAULT 'large'");
            } catch (Throwable) {}
            try {
                $pdo->exec("ALTER TABLE categories ADD COLUMN order_position INT DEFAULT 0");
            } catch (Throwable) {}
        }
    }

    public function down(object $pdo): void
    {
        // Fallback for rollback
    }
};
