<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'feature_flags', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->string('flag_name', 64);
            $table->integer('is_enabled')->default(1);
            $table->integer('rollout_percentage')->default(100);
            $table->text('allowed_users')->nullable();
            $table->text('allowed_tenants')->nullable();
            $table->string('description_key', 191)->nullable();
            $table->integer('updated_by')->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'flag_name'], 'uq_feature_flags_tenant_flag');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'feature_flags');
    }
};
