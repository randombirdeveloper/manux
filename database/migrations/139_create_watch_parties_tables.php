<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'watch_parties', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('host_id');
            $table->integer('anime_id')->nullable();
            $table->integer('episode_number')->default(1);
            $table->string('title', 255);
            $table->string('media_url', 512)->nullable();
            $table->decimal('current_timestamp_sec', 10, 2)->default(0.0);
            $table->string('playback_state', 32)->default('paused');
            $table->dateTime('scheduled_at')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->integer('is_active')->default(1);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->index(['tenant_id', 'is_active'], 'idx_watch_parties_active');
        });

        $this->createTable($pdo, 'watch_party_participants', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('party_id');
            $table->integer('user_id');
            $table->integer('is_host')->default(0);
            $table->dateTime('joined_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('last_heartbeat_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'party_id', 'user_id'], 'uq_watch_party_user');
            $table->index(['tenant_id', 'party_id'], 'idx_party_participants');
        });

        $this->createTable($pdo, 'watch_party_chat', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('party_id');
            $table->integer('user_id');
            $table->text('message');
            $table->decimal('timestamp_sec', 10, 2)->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->index(['tenant_id', 'party_id', 'created_at'], 'idx_party_chat_time');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'watch_party_chat');
        $this->dropTableIfExists($pdo, 'watch_party_participants');
        $this->dropTableIfExists($pdo, 'watch_parties');
    }
};
