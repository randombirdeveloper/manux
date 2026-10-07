<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class () extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'extension_installations')) {
            $this->createTable($pdo, 'extension_installations', function (Blueprint $table): void {
                $table->id();
                $table->string('extension_id', 64)->unique();
                $table->string('installed_version', 32);
                $table->string('source', 32)->default('local');
                $table->string('payload_digest', 64)->nullable();
                $table->string('key_id', 64)->nullable();
                $table->string('trust_verdict', 32)->default('unsigned');
                $table->dateTime('installed_at');
                $table->dateTime('updated_at');
            });
        }

        if (!$this->hasTable($pdo, 'extension_operations')) {
            $this->createTable($pdo, 'extension_operations', function (Blueprint $table): void {
                $table->id();
                $table->string('operation_uuid', 64)->unique();
                $table->string('extension_id', 64);
                $table->string('operation_type', 32);
                $table->string('status', 32)->default('pending');
                $table->string('from_version', 32)->nullable();
                $table->string('to_version', 32)->nullable();
                $table->integer('actor_id')->nullable();
                $table->string('idempotency_key', 64)->nullable();
                $table->text('plan_summary')->nullable();
                $table->string('error_key', 128)->nullable();
                $table->dateTime('created_at');
                $table->dateTime('completed_at')->nullable();
                $table->index('extension_id', 'idx_ext_ops_ext_id');
                $table->index('idempotency_key', 'idx_ext_ops_idempotency');
            });
        }

        if (!$this->hasTable($pdo, 'extension_operation_steps')) {
            $this->createTable($pdo, 'extension_operation_steps', function (Blueprint $table): void {
                $table->id();
                $table->integer('operation_id');
                $table->string('step_name', 64);
                $table->string('status', 32)->default('pending');
                $table->integer('duration_ms')->default(0);
                $table->text('error_message')->nullable();
                $table->text('step_output')->nullable();
                $table->dateTime('created_at');
                $table->index('operation_id', 'idx_ext_op_steps_op_id');
            });
        }

        if (!$this->hasTable($pdo, 'extension_trust_decisions')) {
            $this->createTable($pdo, 'extension_trust_decisions', function (Blueprint $table): void {
                $table->id();
                $table->string('extension_id', 64);
                $table->string('package_digest', 64);
                $table->string('decision', 32);
                $table->integer('user_id');
                $table->text('justification');
                $table->dateTime('created_at');
            });
        }

        if (!$this->hasTable($pdo, 'extension_backups')) {
            $this->createTable($pdo, 'extension_backups', function (Blueprint $table): void {
                $table->id();
                $table->string('extension_id', 64);
                $table->string('version', 32);
                $table->string('backup_path', 255);
                $table->string('checksum', 64);
                $table->boolean('verified_restorable')->default(false);
                $table->dateTime('created_at');
                $table->dateTime('restored_at')->nullable();
                $table->index('extension_id', 'idx_ext_backups_ext_id');
            });
        }

        if (!$this->hasTable($pdo, 'marketplace_connections')) {
            $this->createTable($pdo, 'marketplace_connections', function (Blueprint $table): void {
                $table->id();
                $table->string('endpoint_url', 255);
                $table->string('token_fingerprint', 64)->nullable();
                $table->dateTime('last_synced_at')->nullable();
                $table->string('connection_status', 32)->default('unconfigured');
                $table->dateTime('created_at');
                $table->dateTime('updated_at');
            });
        }
    }

    public function down(object $pdo): void
    {
        $tables = [
            'marketplace_connections',
            'extension_backups',
            'extension_trust_decisions',
            'extension_operation_steps',
            'extension_operations',
            'extension_installations',
        ];

        foreach ($tables as $table) {
            if ($this->hasTable($pdo, $table)) {
                $this->dropTable($pdo, $table);
            }
        }
    }
};
