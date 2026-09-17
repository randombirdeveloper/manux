<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'users', 'email_verified_at', 'VARCHAR(19) NULL');
        $this->addColumn($pdo, 'users', 'email_verification_required', 'TINYINT NOT NULL DEFAULT 0');
        $this->addColumn($pdo, 'users', 'terms_agreed_version', 'VARCHAR(50) NULL');
        $this->addColumn($pdo, 'users', 'terms_agreed_at', 'VARCHAR(19) NULL');

        $this->createTable($pdo, 'email_verification_tokens', function (Blueprint $table): void {
            $table->id();
            $table->integer('user_id');
            $table->string('token_hash', 64)->unique();
            $table->string('expires_at', 19);
            $table->string('created_at', 19);
            $table->string('used_at', 19)->nullable();
            $table->index(['user_id'], 'idx_email_verif_user');
            $table->index(['token_hash'], 'idx_email_verif_token');
        });

        $this->createTable($pdo, 'remember_login_tokens', function (Blueprint $table): void {
            $table->id();
            $table->integer('user_id');
            $table->string('selector', 64)->unique();
            $table->string('secret_hash', 255);
            $table->string('user_agent', 255)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('expires_at', 19);
            $table->string('created_at', 19);
            $table->string('updated_at', 19);
            $table->index(['user_id'], 'idx_remember_tokens_user');
            $table->index(['selector'], 'idx_remember_tokens_selector');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'remember_login_tokens');
        $this->dropTableIfExists($pdo, 'email_verification_tokens');
        $this->dropColumn($pdo, 'users', 'terms_agreed_at');
        $this->dropColumn($pdo, 'users', 'terms_agreed_version');
        $this->dropColumn($pdo, 'users', 'email_verification_required');
        $this->dropColumn($pdo, 'users', 'email_verified_at');
    }
};
