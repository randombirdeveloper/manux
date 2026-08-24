<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS theme_customizations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            theme_name VARCHAR(64) NOT NULL,
            section VARCHAR(64) NOT NULL,
            key_name VARCHAR(64) NOT NULL,
            value_text TEXT NOT NULL,
            tenant_id VARCHAR(64) DEFAULT 'default',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(theme_name, section, key_name, tenant_id)
        )");
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS theme_customizations");
    }
};
