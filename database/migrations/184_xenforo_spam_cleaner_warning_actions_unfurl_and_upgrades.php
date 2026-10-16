<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class () extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'spam_cleaner_logs')) {
            $this->createTable($pdo, 'spam_cleaner_logs', function (Blueprint $table): void {
                $table->id();
                $table->integer('target_user_id');
                $table->integer('moderator_id');
                $table->integer('previous_status')->default(1);
                $table->text('deleted_thread_ids_json');
                $table->text('deleted_post_ids_json');
                $table->string('restored_at', 32)->nullable();
                $table->string('tenant_id', 64)->default('default');
                $table->string('created_at', 32);
                $table->index(['target_user_id']);
            });
        }

        if (!$this->hasTable($pdo, 'warning_actions')) {
            $this->createTable($pdo, 'warning_actions', function (Blueprint $table): void {
                $table->id();
                $table->integer('points_threshold');
                $table->string('action_type', 40);
                $table->integer('target_role_id')->nullable();
                $table->integer('duration_days')->nullable();
                $table->string('tenant_id', 64)->default('default');
                $table->string('created_at', 32);
                $table->index(['points_threshold']);
            });
        }

        if (!$this->hasTable($pdo, 'url_unfurl_cache')) {
            $this->createTable($pdo, 'url_unfurl_cache', function (Blueprint $table): void {
                $table->id();
                $table->string('url_hash', 64);
                $table->string('url', 500);
                $table->string('title', 255);
                $table->text('description')->nullable();
                $table->string('image_url', 500)->nullable();
                $table->string('site_name', 120)->nullable();
                $table->string('fetched_at', 32);
                $table->string('expires_at', 32);
                $table->string('tenant_id', 64)->default('default');
                $table->unique(['url_hash', 'tenant_id']);
            });
        }

        if (!$this->hasTable($pdo, 'user_upgrade_plans')) {
            $this->createTable($pdo, 'user_upgrade_plans', function (Blueprint $table): void {
                $table->id();
                $table->string('plan_key', 64);
                $table->string('title', 150);
                $table->text('description')->nullable();
                $table->integer('price_cents');
                $table->string('currency', 12)->default('USD');
                $table->integer('duration_days')->default(30);
                $table->integer('target_role_id');
                $table->integer('is_active')->default(1);
                $table->string('tenant_id', 64)->default('default');
                $table->string('created_at', 32);
                $table->unique(['plan_key', 'tenant_id']);
            });
        }

        if (!$this->hasTable($pdo, 'user_upgrade_subscriptions')) {
            $this->createTable($pdo, 'user_upgrade_subscriptions', function (Blueprint $table): void {
                $table->id();
                $table->integer('user_id');
                $table->string('plan_key', 64);
                $table->integer('target_role_id');
                $table->string('status', 24)->default('active');
                $table->string('payment_reference', 120);
                $table->string('starts_at', 32);
                $table->string('expires_at', 32);
                $table->string('tenant_id', 64)->default('default');
                $table->string('created_at', 32);
                $table->index(['user_id', 'status']);
                $table->index(['expires_at', 'status']);
            });
        }
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'user_upgrade_subscriptions');
        $this->dropTableIfExists($pdo, 'user_upgrade_plans');
        $this->dropTableIfExists($pdo, 'url_unfurl_cache');
        $this->dropTableIfExists($pdo, 'warning_actions');
        $this->dropTableIfExists($pdo, 'spam_cleaner_logs');
    }
};
