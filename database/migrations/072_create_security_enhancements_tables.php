<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'security_login_attempts', function (Blueprint $table): void {
            $table->id();
            $table->string('email_hash', 64);
            $table->string('ip_address', 45);
            $table->integer('user_id')->nullable();
            $table->string('country', 80)->nullable();
            $table->string('city', 120)->nullable();
            $table->tinyInteger('was_successful')->default(0);
            $table->dateTime('created_at');
            $table->index(['email_hash', 'ip_address', 'created_at'], 'idx_security_login_window');
        });
        $this->createTable($pdo, 'user_security_sessions', function (Blueprint $table): void {
            $table->id();
            $table->integer('user_id');
            $table->string('session_hash', 64)->unique();
            $table->string('ip_address', 45);
            $table->string('user_agent', 255);
            $table->string('country', 80)->nullable();
            $table->string('city', 120)->nullable();
            $table->dateTime('last_seen_at');
            $table->dateTime('revoked_at')->nullable();
            $table->dateTime('created_at');
            $table->index(['user_id', 'revoked_at'], 'idx_user_security_sessions');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'user_security_sessions');
        $this->dropTableIfExists($pdo, 'security_login_attempts');
    }
};
