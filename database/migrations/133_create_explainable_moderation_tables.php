<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'moderation_verdicts', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->string('content_type', 32)->default('post');
            $table->integer('content_id')->default(0);
            $table->integer('user_id')->default(0);
            $table->string('verdict', 32)->default('approved');
            $table->decimal('confidence_score', 5, 2)->default(0.00);
            $table->text('matched_rules');
            $table->string('action_taken', 32)->default('none');
            $table->string('moderator_feedback', 32)->nullable();
            $table->text('moderator_feedback_notes')->nullable();
            $table->integer('reviewed_by')->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->index(['tenant_id', 'content_type', 'content_id'], 'idx_mod_verdicts_content');
            $table->index(['tenant_id', 'verdict', 'created_at'], 'idx_mod_verdicts_verdict');
        });

        $this->createTable($pdo, 'moderation_quarantine', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('verdict_id')->default(0);
            $table->string('content_type', 32)->default('post');
            $table->integer('content_id')->default(0);
            $table->text('original_text');
            $table->string('status', 32)->default('pending');
            $table->integer('resolved_by')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->index(['tenant_id', 'status', 'created_at'], 'idx_mod_quarantine_status');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'moderation_quarantine');
        $this->dropTableIfExists($pdo, 'moderation_verdicts');
    }
};
