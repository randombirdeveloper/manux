<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $pdo->exec('UPDATE personal_access_tokens SET user_id = tokenable_id WHERE user_id IS NULL OR user_id = 0');
        $pdo->exec("UPDATE personal_access_tokens SET token_hash = token WHERE token_hash IS NULL OR token_hash = ''");
        $pdo->exec("UPDATE personal_access_tokens SET abilities_json = COALESCE(abilities, '[]') WHERE abilities_json IS NULL");

        if ($this->driver($pdo) === 'sqlite') {
            $this->createTable($pdo, 'personal_access_tokens_canonical', function (Blueprint $table) {
                $table->id();
                $table->integer('tokenable_id')->nullable();
                $table->integer('user_id');
                $table->string('name', 100);
                $table->string('token', 64)->nullable();
                $table->string('token_hash', 64);
                $table->text('abilities')->nullable();
                $table->text('abilities_json')->default('[]');
                $table->string('last_used_at', 19)->nullable();
                $table->string('expires_at', 19)->nullable();
                $table->string('revoked_at', 19)->nullable();
                $table->string('created_at', 19);
            });
            $pdo->exec("INSERT INTO personal_access_tokens_canonical (
                id, tokenable_id, user_id, name, token, token_hash, abilities, abilities_json,
                last_used_at, expires_at, revoked_at, created_at
            ) SELECT
                id, tokenable_id, user_id, name, token, token_hash, abilities, COALESCE(abilities_json, '[]'),
                last_used_at, expires_at, revoked_at, created_at
            FROM personal_access_tokens");
            $this->dropTable($pdo, 'personal_access_tokens');
            $pdo->exec('ALTER TABLE personal_access_tokens_canonical RENAME TO personal_access_tokens');
            $this->addUniqueIndex($pdo, 'personal_access_tokens', 'uq_pat_token_hash', ['token_hash']);
            return;
        }

        $this->dropIndex($pdo, 'personal_access_tokens', 'idx_pat_token_hash');
        $pdo->exec('ALTER TABLE personal_access_tokens MODIFY tokenable_id INT NULL');
        $pdo->exec('ALTER TABLE personal_access_tokens MODIFY token VARCHAR(64) NULL');
        $pdo->exec('ALTER TABLE personal_access_tokens MODIFY user_id INT NOT NULL');
        $pdo->exec('ALTER TABLE personal_access_tokens MODIFY token_hash VARCHAR(64) NOT NULL');
        $pdo->exec('ALTER TABLE personal_access_tokens MODIFY abilities_json TEXT NOT NULL');
        $this->addUniqueIndex($pdo, 'personal_access_tokens', 'uq_pat_token_hash', ['token_hash']);
    }

    public function down(object $pdo): void
    {
        $pdo->exec('UPDATE personal_access_tokens SET tokenable_id = user_id WHERE tokenable_id IS NULL OR tokenable_id = 0');
        $pdo->exec("UPDATE personal_access_tokens SET token = token_hash WHERE token IS NULL OR token = ''");
        $pdo->exec('UPDATE personal_access_tokens SET abilities = abilities_json WHERE abilities IS NULL');

        if ($this->driver($pdo) === 'sqlite') {
            $this->createTable($pdo, 'personal_access_tokens_legacy', function (Blueprint $table) {
                $table->id();
                $table->integer('tokenable_id');
                $table->integer('user_id')->nullable();
                $table->string('name', 100);
                $table->string('token', 64)->unique();
                $table->string('token_hash', 64)->nullable();
                $table->text('abilities')->nullable();
                $table->text('abilities_json')->nullable();
                $table->string('last_used_at', 19)->nullable();
                $table->string('expires_at', 19)->nullable();
                $table->string('revoked_at', 19)->nullable();
                $table->string('created_at', 19);
            });
            $pdo->exec("INSERT INTO personal_access_tokens_legacy (
                id, tokenable_id, user_id, name, token, token_hash, abilities, abilities_json,
                last_used_at, expires_at, revoked_at, created_at
            ) SELECT
                id, tokenable_id, user_id, name, token, token_hash, abilities, abilities_json,
                last_used_at, expires_at, revoked_at, created_at
            FROM personal_access_tokens");
            $this->dropTable($pdo, 'personal_access_tokens');
            $pdo->exec('ALTER TABLE personal_access_tokens_legacy RENAME TO personal_access_tokens');
            $this->addIndex($pdo, 'personal_access_tokens', 'idx_pat_token_hash', ['token_hash']);
            return;
        }

        $this->dropIndex($pdo, 'personal_access_tokens', 'uq_pat_token_hash');
        $pdo->exec('ALTER TABLE personal_access_tokens MODIFY tokenable_id INT NOT NULL');
        $pdo->exec('ALTER TABLE personal_access_tokens MODIFY token VARCHAR(64) NOT NULL');
        $pdo->exec('ALTER TABLE personal_access_tokens MODIFY user_id INT NULL');
        $pdo->exec('ALTER TABLE personal_access_tokens MODIFY token_hash VARCHAR(64) NULL');
        $pdo->exec('ALTER TABLE personal_access_tokens MODIFY abilities_json TEXT NULL');
        $this->addIndex($pdo, 'personal_access_tokens', 'idx_pat_token_hash', ['token_hash']);
    }
};
