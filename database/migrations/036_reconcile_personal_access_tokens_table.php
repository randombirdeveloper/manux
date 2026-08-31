<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'personal_access_tokens', 'user_id', 'INT NULL');
        $this->addColumn($pdo, 'personal_access_tokens', 'token_hash', 'VARCHAR(64) NULL');
        $this->addColumn($pdo, 'personal_access_tokens', 'abilities_json', 'TEXT NULL');
        $this->addColumn($pdo, 'personal_access_tokens', 'expires_at', 'VARCHAR(19) NULL');
        $this->addColumn($pdo, 'personal_access_tokens', 'revoked_at', 'VARCHAR(19) NULL');
        $pdo->exec('UPDATE personal_access_tokens SET user_id = tokenable_id WHERE user_id IS NULL OR user_id = 0');
        $pdo->exec("UPDATE personal_access_tokens SET token_hash = token WHERE token_hash IS NULL OR token_hash = ''");
        $pdo->exec('UPDATE personal_access_tokens SET abilities_json = abilities WHERE abilities_json IS NULL');
    }

    public function down(object $pdo): void
    {
        $this->dropColumn($pdo, 'personal_access_tokens', 'revoked_at');
        $this->dropColumn($pdo, 'personal_access_tokens', 'expires_at');
        $this->dropColumn($pdo, 'personal_access_tokens', 'abilities_json');
        $this->dropColumn($pdo, 'personal_access_tokens', 'token_hash');
        $this->dropColumn($pdo, 'personal_access_tokens', 'user_id');
    }
};
