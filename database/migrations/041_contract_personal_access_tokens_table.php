<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $pdo->exec('UPDATE personal_access_tokens SET user_id = tokenable_id WHERE user_id IS NULL OR user_id = 0');
        $pdo->exec("UPDATE personal_access_tokens SET token_hash = token WHERE token_hash IS NULL OR token_hash = ''");
        $pdo->exec('UPDATE personal_access_tokens SET abilities_json = abilities WHERE abilities_json IS NULL');

        if ($this->driver($pdo) === 'sqlite') {
            $pdo->exec("CREATE TABLE personal_access_tokens_canonical (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tokenable_id INTEGER NULL,
                user_id INTEGER NOT NULL,
                name VARCHAR(100) NOT NULL,
                token VARCHAR(64) NULL,
                token_hash VARCHAR(64) NOT NULL,
                abilities TEXT NULL,
                abilities_json TEXT NOT NULL DEFAULT '[]',
                last_used_at VARCHAR(19) NULL,
                expires_at VARCHAR(19) NULL,
                revoked_at VARCHAR(19) NULL,
                created_at VARCHAR(19) NOT NULL
            )");
            $pdo->exec("INSERT INTO personal_access_tokens_canonical (
                id, tokenable_id, user_id, name, token, token_hash, abilities, abilities_json,
                last_used_at, expires_at, revoked_at, created_at
            ) SELECT
                id, tokenable_id, user_id, name, token, token_hash, abilities, COALESCE(abilities_json, '[]'),
                last_used_at, expires_at, revoked_at, created_at
            FROM personal_access_tokens");
            $pdo->exec('DROP TABLE personal_access_tokens');
            $pdo->exec('ALTER TABLE personal_access_tokens_canonical RENAME TO personal_access_tokens');
            $pdo->exec('CREATE UNIQUE INDEX uq_pat_token_hash ON personal_access_tokens (token_hash)');
            return;
        }

        $this->dropIndex($pdo, 'personal_access_tokens', 'idx_pat_token_hash');
        $pdo->exec('ALTER TABLE personal_access_tokens MODIFY tokenable_id INT NULL');
        $pdo->exec('ALTER TABLE personal_access_tokens MODIFY token VARCHAR(64) NULL');
        $pdo->exec('ALTER TABLE personal_access_tokens MODIFY user_id INT NOT NULL');
        $pdo->exec('ALTER TABLE personal_access_tokens MODIFY token_hash VARCHAR(64) NOT NULL');
        $pdo->exec("ALTER TABLE personal_access_tokens MODIFY abilities_json TEXT NOT NULL DEFAULT '[]'");
        $pdo->exec('CREATE UNIQUE INDEX uq_pat_token_hash ON personal_access_tokens (token_hash)');
    }

    public function down(object $pdo): void
    {
        $pdo->exec('UPDATE personal_access_tokens SET tokenable_id = user_id WHERE tokenable_id IS NULL OR tokenable_id = 0');
        $pdo->exec("UPDATE personal_access_tokens SET token = token_hash WHERE token IS NULL OR token = ''");
        $pdo->exec('UPDATE personal_access_tokens SET abilities = abilities_json WHERE abilities IS NULL');

        if ($this->driver($pdo) === 'sqlite') {
            $pdo->exec("CREATE TABLE personal_access_tokens_legacy (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tokenable_id INTEGER NOT NULL,
                user_id INTEGER NULL,
                name VARCHAR(100) NOT NULL,
                token VARCHAR(64) NOT NULL UNIQUE,
                token_hash VARCHAR(64) NULL,
                abilities TEXT NULL,
                abilities_json TEXT NULL,
                last_used_at VARCHAR(19) NULL,
                expires_at VARCHAR(19) NULL,
                revoked_at VARCHAR(19) NULL,
                created_at VARCHAR(19) NOT NULL
            )");
            $pdo->exec("INSERT INTO personal_access_tokens_legacy (
                id, tokenable_id, user_id, name, token, token_hash, abilities, abilities_json,
                last_used_at, expires_at, revoked_at, created_at
            ) SELECT
                id, tokenable_id, user_id, name, token, token_hash, abilities, abilities_json,
                last_used_at, expires_at, revoked_at, created_at
            FROM personal_access_tokens");
            $pdo->exec('DROP TABLE personal_access_tokens');
            $pdo->exec('ALTER TABLE personal_access_tokens_legacy RENAME TO personal_access_tokens');
            $pdo->exec('CREATE INDEX idx_pat_token_hash ON personal_access_tokens (token_hash)');
            return;
        }

        $this->dropIndex($pdo, 'personal_access_tokens', 'uq_pat_token_hash');
        $pdo->exec('ALTER TABLE personal_access_tokens MODIFY tokenable_id INT NOT NULL');
        $pdo->exec('ALTER TABLE personal_access_tokens MODIFY token VARCHAR(64) NOT NULL');
        $pdo->exec('ALTER TABLE personal_access_tokens MODIFY user_id INT NULL');
        $pdo->exec('ALTER TABLE personal_access_tokens MODIFY token_hash VARCHAR(64) NULL');
        $pdo->exec('ALTER TABLE personal_access_tokens MODIFY abilities_json TEXT NULL');
        $pdo->exec('CREATE INDEX idx_pat_token_hash ON personal_access_tokens (token_hash)');
    }
};
