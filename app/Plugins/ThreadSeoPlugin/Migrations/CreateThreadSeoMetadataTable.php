<?php

declare(strict_types=1);

namespace App\Plugins\ThreadSeoPlugin\Migrations;

use App\Database\Migration;
use PDO;

class CreateThreadSeoMetadataTable extends Migration
{
    public function up(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $driver = $this->driver($pdo);

        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS thread_seo_metadata (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                thread_id INTEGER NOT NULL UNIQUE,
                meta_title VARCHAR(255) NULL,
                meta_description TEXT NULL,
                meta_keywords VARCHAR(500) NULL,
                canonical_url VARCHAR(500) NULL,
                og_image VARCHAR(500) NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                FOREIGN KEY (thread_id) REFERENCES threads(id) ON DELETE CASCADE
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_thread_seo_thread_id ON thread_seo_metadata (thread_id)");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS thread_seo_metadata (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                thread_id BIGINT UNSIGNED NOT NULL UNIQUE,
                meta_title VARCHAR(255) NULL,
                meta_description TEXT NULL,
                meta_keywords VARCHAR(500) NULL,
                canonical_url VARCHAR(500) NULL,
                og_image VARCHAR(500) NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                INDEX idx_thread_seo_thread_id (thread_id),
                CONSTRAINT fk_thread_seo_thread_id FOREIGN KEY (thread_id) REFERENCES threads (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $pdo->exec("DROP TABLE IF EXISTS thread_seo_metadata");
    }
}
