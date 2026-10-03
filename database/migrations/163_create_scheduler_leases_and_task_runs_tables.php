<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'scheduler_leases')) {
            $this->createTable($pdo, 'scheduler_leases', function (Blueprint $table) {
                $table->id();
                $table->string('lease_key', 128);
                $table->string('owner_token', 64);
                $table->dateTime('acquired_at');
                $table->dateTime('expires_at');
            });
            $this->addUniqueIndex($pdo, 'scheduler_leases', 'uniq_scheduler_lease_key', ['lease_key']);
        }

        if (!$this->hasTable($pdo, 'scheduled_task_runs')) {
            $this->createTable($pdo, 'scheduled_task_runs', function (Blueprint $table) {
                $table->id();
                $table->string('task_key', 128);
                $table->string('tenant_id', 64)->default('default');
                $table->string('scheduled_slot', 32);
                $table->string('status', 32)->default('running');
                $table->dateTime('started_at');
                $table->dateTime('finished_at')->nullable();
                $table->integer('duration_ms')->default(0);
                $table->text('result_summary')->nullable();
                $table->text('error')->nullable();
            });
            $this->addUniqueIndex($pdo, 'scheduled_task_runs', 'uniq_scheduler_task_slot', ['task_key', 'tenant_id', 'scheduled_slot']);
            $this->addIndex($pdo, 'scheduled_task_runs', 'idx_scheduler_runs_status', ['status', 'started_at']);
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'scheduled_task_runs')) {
            $this->dropTable($pdo, 'scheduled_task_runs');
        }

        if ($this->hasTable($pdo, 'scheduler_leases')) {
            $this->dropTable($pdo, 'scheduler_leases');
        }
    }
};
