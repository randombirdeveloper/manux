<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'feed_preferences', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('user_id');
            $table->decimal('discovery_ratio', 3, 2)->default('0.30');
            $table->integer('learn_from_behavior')->default(1);
            $table->integer('revision')->default(1);
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'user_id'], 'uniq_feed_pref');
        });

        $this->createTable($pdo, 'feed_preference_targets', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('user_id');
            $table->string('target_type', 32);
            $table->integer('target_id');
            $table->string('action', 32);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->index(['tenant_id', 'user_id', 'target_type', 'target_id'], 'idx_user_pref_target');
        });

        $this->createTable($pdo, 'feed_events', function (Blueprint $table): void {
            $table->bigId();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('user_id');
            $table->integer('thread_id');
            $table->string('event_type', 32);
            $table->text('event_payload')->nullable();
            $table->string('event_date', 10);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->index(['tenant_id', 'user_id', 'thread_id', 'event_type', 'event_date'], 'idx_events_dedup');
            $table->index(['created_at'], 'idx_events_purge');
        });

        $this->createTable($pdo, 'feed_affinities', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('user_id');
            $table->string('affinity_type', 32);
            $table->integer('target_id');
            $table->decimal('score', 6, 3)->default('0.000');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'user_id', 'affinity_type', 'target_id'], 'uniq_user_affinity');
        });

        $this->createTable($pdo, 'feed_topic_features', function (Blueprint $table): void {
            $table->integer('thread_id')->primary();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('category_id');
            $table->integer('author_id');
            $table->string('title', 255);
            $table->string('slug', 255);
            $table->text('safe_excerpt');
            $table->integer('reply_count')->default(0);
            $table->integer('view_count')->default(0);
            $table->integer('like_count')->default(0);
            $table->integer('random_key')->default(0);
            $table->integer('is_pinned')->default(0);
            $table->integer('is_locked')->default(0);
            $table->integer('content_version')->default(1);
            $table->dateTime('thread_created_at');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->index(['tenant_id', 'category_id', 'thread_created_at'], 'idx_features_lookup');
            $table->index(['tenant_id', 'random_key', 'thread_id'], 'idx_features_discovery');
        });

        $this->createTable($pdo, 'feed_sessions', function (Blueprint $table): void {
            $table->string('session_id', 64)->primary();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('user_id')->default(0);
            $table->integer('seed')->default(0);
            $table->integer('algorithm_version')->default(1);
            $table->integer('preference_version')->default(1);
            $table->dateTime('expires_at');
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->index(['expires_at'], 'idx_session_purge');
        });

        $this->createTable($pdo, 'feed_session_items', function (Blueprint $table): void {
            $table->bigId();
            $table->string('session_id', 64);
            $table->integer('rank_position');
            $table->integer('thread_id');
            $table->integer('is_discovery')->default(0);
            $table->string('reason_code', 32)->default('relevant');
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['session_id', 'rank_position'], 'uniq_session_rank');
            $table->unique(['session_id', 'thread_id'], 'uniq_session_thread');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'feed_session_items');
        $this->dropTableIfExists($pdo, 'feed_sessions');
        $this->dropTableIfExists($pdo, 'feed_topic_features');
        $this->dropTableIfExists($pdo, 'feed_affinities');
        $this->dropTableIfExists($pdo, 'feed_events');
        $this->dropTableIfExists($pdo, 'feed_preference_targets');
        $this->dropTableIfExists($pdo, 'feed_preferences');
    }
};
