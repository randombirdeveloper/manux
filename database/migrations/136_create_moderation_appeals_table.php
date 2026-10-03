<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'moderation_appeals', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('user_id');
            $table->integer('action_id')->nullable();
            $table->integer('report_id')->nullable();
            $table->integer('verdict_id')->nullable();
            $table->string('target_type', 32)->default('post');
            $table->integer('target_id');
            $table->text('reason');
            $table->string('status', 32)->default('pending');
            $table->integer('reviewer_id')->nullable();
            $table->text('reviewer_notes')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->index(['tenant_id', 'user_id', 'status'], 'idx_mod_appeals_user_status');
            $table->index(['tenant_id', 'status', 'created_at'], 'idx_mod_appeals_status_created');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'moderation_appeals');
    }
};
