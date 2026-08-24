<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $driver = method_exists($pdo, 'getAttribute') ? $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) : 'sqlite';
        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS page_layouts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name VARCHAR(128) NOT NULL,
                slug VARCHAR(128) NOT NULL,
                route_pattern VARCHAR(255) DEFAULT '',
                layout_data TEXT NOT NULL,
                is_active INTEGER DEFAULT 1,
                tenant_id VARCHAR(64) DEFAULT 'default',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE(slug, tenant_id)
            )");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS page_layouts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(128) NOT NULL,
                slug VARCHAR(128) NOT NULL,
                route_pattern VARCHAR(255) DEFAULT '',
                layout_data TEXT NOT NULL,
                is_active INTEGER DEFAULT 1,
                tenant_id VARCHAR(64) DEFAULT 'default',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE(slug, tenant_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS page_layouts");
    }
};
