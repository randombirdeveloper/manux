<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'inbound_reply_tokens')) {
            $this->createTable($pdo, 'inbound_reply_tokens', function (Blueprint $table): void {
                $table->id();
                $table->string('tenant_id', 64)->default('default');
                $table->string('token_hash', 64)->unique();
                $table->integer('user_id');
                $table->integer('thread_id');
                $table->integer('post_id')->nullable();
                $table->dateTime('expires_at');
                $table->dateTime('used_at')->nullable();
                $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
                $table->index(['tenant_id', 'token_hash'], 'idx_inbound_tokens_hash');
                $table->index(['tenant_id', 'user_id', 'thread_id'], 'idx_inbound_tokens_user_thread');
            });
        }

        if (!$this->hasTable($pdo, 'inbound_email_idempotency')) {
            $this->createTable($pdo, 'inbound_email_idempotency', function (Blueprint $table): void {
                $table->id();
                $table->string('tenant_id', 64)->default('default');
                $table->string('message_id_hash', 64)->unique();
                $table->string('status', 32)->default('processed');
                $table->integer('post_id')->nullable();
                $table->string('error_code', 64)->nullable();
                $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
                $table->index(['tenant_id', 'message_id_hash'], 'idx_inbound_idempotency_msg');
            });
        }
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'inbound_email_idempotency');
        $this->dropTableIfExists($pdo, 'inbound_reply_tokens');
    }
};
