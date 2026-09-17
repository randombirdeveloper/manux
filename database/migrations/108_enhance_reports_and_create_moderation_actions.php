<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'reports')) {
            $this->addColumn($pdo, 'reports', 'assigned_to', 'INTEGER NULL');
            $this->addColumn($pdo, 'reports', 'revision', 'INTEGER NOT NULL DEFAULT 1');
            $this->addColumn($pdo, 'reports', 'last_action_at', 'DATETIME NULL');
            $this->addIndex($pdo, 'reports', 'idx_reports_assigned_status', ['assigned_to', 'status']);
        }

        $this->createTable($pdo, 'moderation_actions', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('report_id');
            $table->integer('moderator_id');
            $table->string('action_type', 32);
            $table->text('note')->nullable();
            $table->integer('revision')->default(1);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->index(['report_id', 'created_at']);
            $table->index(['tenant_id', 'moderator_id']);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'moderation_actions');

        if ($this->hasTable($pdo, 'reports')) {
            $this->dropIndex($pdo, 'reports', 'idx_reports_assigned_status');
            $this->dropColumn($pdo, 'reports', 'last_action_at');
            $this->dropColumn($pdo, 'reports', 'revision');
            $this->dropColumn($pdo, 'reports', 'assigned_to');
        }
    }
};
