<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class () extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'migration_runs')) {
            $this->createTable($pdo, 'migration_runs', function (Blueprint $table): void {
                $table->id();
                $table->string('run_uuid', 64)->unique();
                $table->integer('tenant_id')->default(1);
                $table->string('source_platform', 64);
                $table->string('mode', 32)->default('one_off');
                $table->string('status', 32)->default('draft');
                $table->string('source_connection_type', 32)->default('direct_db');
                $table->text('source_config_encrypted')->nullable();
                $table->text('target_options')->nullable();
                $table->text('stats')->nullable();
                $table->string('current_step', 64)->nullable();
                $table->integer('pass_number')->default(1);
                $table->integer('created_by')->nullable();
                $table->dateTime('started_at')->nullable();
                $table->dateTime('completed_at')->nullable();
                $table->dateTime('created_at');
                $table->dateTime('updated_at');
                $table->index('tenant_id', 'idx_mig_runs_tenant');
                $table->index('status', 'idx_mig_runs_status');
            });
        }

        if (!$this->hasTable($pdo, 'migration_steps')) {
            $this->createTable($pdo, 'migration_steps', function (Blueprint $table): void {
                $table->id();
                $table->string('run_uuid', 64);
                $table->string('step_key', 64);
                $table->string('phase', 32)->default('initial_copy');
                $table->string('status', 32)->default('pending');
                $table->text('cursor_state')->nullable();
                $table->integer('total_items')->default(0);
                $table->integer('processed_items')->default(0);
                $table->integer('failed_items')->default(0);
                $table->text('error_message')->nullable();
                $table->dateTime('started_at')->nullable();
                $table->dateTime('completed_at')->nullable();
                $table->index('run_uuid', 'idx_mig_steps_run_uuid');
                $table->index('step_key', 'idx_mig_steps_key');
            });
        }

        if (!$this->hasTable($pdo, 'migration_id_map')) {
            $this->createTable($pdo, 'migration_id_map', function (Blueprint $table): void {
                $table->id();
                $table->string('run_uuid', 64);
                $table->integer('tenant_id')->default(1);
                $table->string('entity_type', 64);
                $table->string('source_id', 128);
                $table->string('target_id', 128);
                $table->text('metadata')->nullable();
                $table->dateTime('created_at');
                $table->index('run_uuid', 'idx_mig_idmap_run_uuid');
                $table->index(['run_uuid', 'entity_type', 'source_id'], 'idx_mig_idmap_lookup');
                $table->index(['entity_type', 'target_id'], 'idx_mig_idmap_target');
            });
        }

        if (!$this->hasTable($pdo, 'migration_issues')) {
            $this->createTable($pdo, 'migration_issues', function (Blueprint $table): void {
                $table->id();
                $table->string('run_uuid', 64);
                $table->string('step_key', 64);
                $table->string('severity', 16)->default('warning');
                $table->string('entity_type', 64)->nullable();
                $table->string('source_id', 128)->nullable();
                $table->string('issue_code', 64);
                $table->text('message');
                $table->text('raw_payload')->nullable();
                $table->boolean('acknowledged')->default(false);
                $table->dateTime('created_at');
                $table->index('run_uuid', 'idx_mig_issues_run_uuid');
                $table->index('severity', 'idx_mig_issues_severity');
            });
        }

        if (!$this->hasTable($pdo, 'migration_feature_matches')) {
            $this->createTable($pdo, 'migration_feature_matches', function (Blueprint $table): void {
                $table->id();
                $table->string('run_uuid', 64);
                $table->string('source_plugin_id', 128);
                $table->string('target_plugin_id', 128)->nullable();
                $table->string('match_type', 32)->default('unmatched');
                $table->integer('confidence_score')->default(0);
                $table->text('data_scope')->nullable();
                $table->text('loss_notices')->nullable();
                $table->string('action_confirmed', 32)->default('ignore');
                $table->dateTime('created_at');
                $table->index('run_uuid', 'idx_mig_feat_matches_run_uuid');
            });
        }

        if (!$this->hasTable($pdo, 'migration_artifacts')) {
            $this->createTable($pdo, 'migration_artifacts', function (Blueprint $table): void {
                $table->id();
                $table->string('run_uuid', 64);
                $table->string('artifact_type', 64);
                $table->string('file_path', 255);
                $table->integer('file_size')->default(0);
                $table->string('file_hash', 64);
                $table->dateTime('expires_at')->nullable();
                $table->dateTime('created_at');
                $table->index('run_uuid', 'idx_mig_art_run_uuid');
            });
        }

        if (!$this->hasTable($pdo, 'legacy_user_passwords')) {
            $this->createTable($pdo, 'legacy_user_passwords', function (Blueprint $table): void {
                $table->id();
                $table->integer('user_id')->unique();
                $table->string('scheme', 64);
                $table->string('hash', 255);
                $table->string('salt', 255)->nullable();
                $table->text('extra')->nullable();
                $table->dateTime('created_at');
                $table->dateTime('updated_at');
                $table->index('user_id', 'idx_legacy_pass_user');
                $table->index('scheme', 'idx_legacy_pass_scheme');
            });
        }
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'legacy_user_passwords');
        $this->dropTableIfExists($pdo, 'migration_artifacts');
        $this->dropTableIfExists($pdo, 'migration_feature_matches');
        $this->dropTableIfExists($pdo, 'migration_issues');
        $this->dropTableIfExists($pdo, 'migration_id_map');
        $this->dropTableIfExists($pdo, 'migration_steps');
        $this->dropTableIfExists($pdo, 'migration_runs');
    }
};
