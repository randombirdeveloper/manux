<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'user_passkey_credentials', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('user_id');
            $table->string('credential_id', 255);
            $table->text('public_key');
            $table->integer('counter')->default(0);
            $table->string('device_name', 128)->default('Security Key');
            $table->string('aaguid', 64)->nullable();
            $table->string('attestation_type', 32)->default('none');
            $table->dateTime('last_used_at')->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['credential_id'], 'uq_passkey_credential_id');
            $table->index(['tenant_id', 'user_id'], 'idx_passkey_tenant_user');
        });

        $this->createTable($pdo, 'passkey_challenge_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('user_id')->nullable();
            $table->string('challenge', 128);
            $table->string('type', 32)->default('login');
            $table->dateTime('expires_at');
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['challenge'], 'uq_passkey_challenge');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'passkey_challenge_tokens');
        $this->dropTableIfExists($pdo, 'user_passkey_credentials');
    }
};
