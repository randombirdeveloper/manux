<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'feed_session_items')) {
            return;
        }

        if ($this->driver($pdo) === 'sqlite') {
            if ($this->hasIndex($pdo, 'feed_session_items', 'uniq_session_content')) {
                return;
            }

            $this->createTable($pdo, 'feed_session_items_canonical', function (Blueprint $table) {
                $table->id();
                $table->string('session_id', 64);
                $table->integer('rank_position');
                $table->integer('thread_id');
                $table->tinyInteger('is_discovery')->default(0);
                $table->string('reason_code', 32)->default('relevant');
                $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
                $table->string('content_type', 32)->default('thread');
                $table->integer('content_id')->default(0);
            });

            $pdo->exec("INSERT INTO feed_session_items_canonical (
                id, session_id, rank_position, thread_id, is_discovery, reason_code, created_at, content_type, content_id
            ) SELECT
                id, session_id, rank_position, thread_id, is_discovery, reason_code, created_at, content_type, content_id
            FROM feed_session_items");

            $this->dropTable($pdo, 'feed_session_items');
            $pdo->exec("ALTER TABLE feed_session_items_canonical RENAME TO feed_session_items");
            $this->addUniqueIndex($pdo, 'feed_session_items', 'uniq_session_rank', ['session_id', 'rank_position']);
            $this->addUniqueIndex($pdo, 'feed_session_items', 'uniq_session_content', ['session_id', 'content_type', 'content_id']);
            $this->addIndex($pdo, 'feed_session_items', 'idx_feed_items_content_lookup', ['session_id', 'content_type', 'content_id']);
            return;
        }

        if ($this->hasIndex($pdo, 'feed_session_items', 'uniq_session_thread')) {
            $this->dropIndex($pdo, 'feed_session_items', 'uniq_session_thread');
        }

        if (!$this->hasIndex($pdo, 'feed_session_items', 'uniq_session_content')) {
            $this->addUniqueIndex($pdo, 'feed_session_items', 'uniq_session_content', ['session_id', 'content_type', 'content_id']);
        }
    }

    public function down(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'feed_session_items')) {
            return;
        }

        if ($this->driver($pdo) === 'sqlite') {
            if ($this->hasIndex($pdo, 'feed_session_items', 'uniq_session_thread')) {
                return;
            }

            $this->createTable($pdo, 'feed_session_items_legacy', function (Blueprint $table) {
                $table->id();
                $table->string('session_id', 64);
                $table->integer('rank_position');
                $table->integer('thread_id');
                $table->tinyInteger('is_discovery')->default(0);
                $table->string('reason_code', 32)->default('relevant');
                $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
                $table->string('content_type', 32)->default('thread');
                $table->integer('content_id')->default(0);
            });

            $pdo->exec("INSERT INTO feed_session_items_legacy (
                id, session_id, rank_position, thread_id, is_discovery, reason_code, created_at, content_type, content_id
            ) SELECT
                id, session_id, rank_position, thread_id, is_discovery, reason_code, created_at, content_type, content_id
            FROM feed_session_items");

            $this->dropTable($pdo, 'feed_session_items');
            $pdo->exec("ALTER TABLE feed_session_items_legacy RENAME TO feed_session_items");
            $this->addUniqueIndex($pdo, 'feed_session_items', 'uniq_session_rank', ['session_id', 'rank_position']);
            $this->addUniqueIndex($pdo, 'feed_session_items', 'uniq_session_thread', ['session_id', 'thread_id']);
            $this->addIndex($pdo, 'feed_session_items', 'idx_feed_items_content_lookup', ['session_id', 'content_type', 'content_id']);
            return;
        }

        if ($this->hasIndex($pdo, 'feed_session_items', 'uniq_session_content')) {
            $this->dropIndex($pdo, 'feed_session_items', 'uniq_session_content');
        }

        if (!$this->hasIndex($pdo, 'feed_session_items', 'uniq_session_thread')) {
            $this->addUniqueIndex($pdo, 'feed_session_items', 'uniq_session_thread', ['session_id', 'thread_id']);
        }
    }
};
