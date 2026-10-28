<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class () extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'users')) {
            if (!$this->hasColumn($pdo, 'users', 'secondary_role_ids')) {
                $this->addColumn($pdo, 'users', 'secondary_role_ids', 'VARCHAR(255) NULL');
            }
            if (!$this->hasColumn($pdo, 'users', 'permission_combination_id')) {
                $this->addColumn($pdo, 'users', 'permission_combination_id', 'INTEGER NULL');
            }
        }

        if (!$this->hasTable($pdo, 'user_secondary_roles')) {
            $this->createTable($pdo, 'user_secondary_roles', function (Blueprint $table): void {
                $table->id();
                $table->integer('user_id');
                $table->integer('role_id');
                $table->string('tenant_id', 64)->default('default');
                $table->string('created_at', 32);
                $table->unique(['user_id', 'role_id', 'tenant_id']);
                $table->index(['role_id']);
            });
        }

        if (!$this->hasTable($pdo, 'node_permissions')) {
            $this->createTable($pdo, 'node_permissions', function (Blueprint $table): void {
                $table->id();
                $table->integer('category_id')->default(0);
                $table->string('role_key', 64);
                $table->string('permission_slug', 120);
                $table->string('state', 16)->default('inherit');
                $table->integer('quota_value')->nullable();
                $table->string('tenant_id', 64)->default('default');
                $table->string('updated_at', 32);
                $table->unique(['category_id', 'role_key', 'permission_slug', 'tenant_id']);
                $table->index(['category_id', 'role_key']);
            });
        }

        if (!$this->hasTable($pdo, 'permission_combinations')) {
            $this->createTable($pdo, 'permission_combinations', function (Blueprint $table): void {
                $table->id();
                $table->string('combination_hash', 64);
                $table->string('role_ids_json', 255);
                $table->text('compiled_matrix_json');
                $table->string('tenant_id', 64)->default('default');
                $table->string('updated_at', 32);
                $table->unique(['combination_hash', 'tenant_id']);
            });
        }

        if (!$this->hasTable($pdo, 'user_group_promotions')) {
            $this->createTable($pdo, 'user_group_promotions', function (Blueprint $table): void {
                $table->id();
                $table->string('rule_key', 80);
                $table->string('title', 150);
                $table->integer('target_role_id');
                $table->string('target_role_name', 80)->nullable();
                $table->string('promotion_mode', 24)->default('secondary');
                $table->text('criteria_json');
                $table->integer('priority')->default(10);
                $table->integer('is_active')->default(1);
                $table->string('tenant_id', 64)->default('default');
                $table->string('created_at', 32);
                $table->unique(['rule_key', 'tenant_id']);
            });
        }

        if (!$this->hasTable($pdo, 'custom_thread_fields')) {
            $this->createTable($pdo, 'custom_thread_fields', function (Blueprint $table): void {
                $table->id();
                $table->string('field_key', 64);
                $table->integer('category_id')->default(0);
                $table->string('label', 120);
                $table->string('field_type', 32)->default('text');
                $table->text('options_json')->nullable();
                $table->string('validation_regex', 255)->nullable();
                $table->integer('is_required')->default(0);
                $table->integer('is_filterable')->default(1);
                $table->string('display_position', 32)->default('header');
                $table->integer('sort_order')->default(0);
                $table->string('tenant_id', 64)->default('default');
                $table->string('created_at', 32);
                $table->unique(['category_id', 'field_key', 'tenant_id']);
            });
        }

        if (!$this->hasTable($pdo, 'custom_thread_field_values')) {
            $this->createTable($pdo, 'custom_thread_field_values', function (Blueprint $table): void {
                $table->id();
                $table->integer('thread_id');
                $table->string('field_key', 64);
                $table->string('field_value', 255);
                $table->string('tenant_id', 64)->default('default');
                $table->string('updated_at', 32);
                $table->unique(['thread_id', 'field_key', 'tenant_id']);
                $table->index(['field_key', 'field_value']);
            });
        }
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'custom_thread_field_values');
        $this->dropTableIfExists($pdo, 'custom_thread_fields');
        $this->dropTableIfExists($pdo, 'user_group_promotions');
        $this->dropTableIfExists($pdo, 'permission_combinations');
        $this->dropTableIfExists($pdo, 'node_permissions');
        $this->dropTableIfExists($pdo, 'user_secondary_roles');

        if ($this->hasTable($pdo, 'users')) {
            $this->dropColumn($pdo, 'users', 'permission_combination_id');
            $this->dropColumn($pdo, 'users', 'secondary_role_ids');
        }
    }
};
