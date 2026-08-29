<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        if ($this->driver($pdo) === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS oauth_identities (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                provider VARCHAR(32) NOT NULL,
                provider_user_id VARCHAR(191) NOT NULL,
                email VARCHAR(255) NOT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                UNIQUE (provider, provider_user_id),
                UNIQUE (user_id, provider)
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_oauth_identities_user_id ON oauth_identities (user_id)");
            return;
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS oauth_identities (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            provider VARCHAR(32) NOT NULL,
            provider_user_id VARCHAR(191) NOT NULL,
            email VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            UNIQUE KEY uq_oauth_provider_identity (provider, provider_user_id),
            UNIQUE KEY uq_oauth_user_provider (user_id, provider),
            INDEX idx_oauth_identities_user_id (user_id),
            CONSTRAINT fk_oauth_identities_user_id FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(object $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS oauth_identities");
    }
};
