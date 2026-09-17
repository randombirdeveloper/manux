<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'community_features', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->string('feature_key', 64);
            $table->integer('is_enabled')->default(0);
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'feature_key'], 'uniq_community_features');
        });

        $this->createTable($pdo, 'user_preferences', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('user_id');
            $table->string('default_feed_tab', 32)->default('community');
            $table->string('search_view_mode', 32)->default('compact');
            $table->integer('revision')->default(1);
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'user_id'], 'uniq_user_preferences');
            $table->index(['user_id']);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'user_preferences');
        $this->dropTableIfExists($pdo, 'community_features');
    }
};
