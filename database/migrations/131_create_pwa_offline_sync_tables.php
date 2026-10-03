<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'pwa_offline_actions', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('user_id');
            $table->string('action_type', 64);
            $table->text('payload');
            $table->string('client_mutation_id', 128);
            $table->string('status', 32)->default('pending');
            $table->integer('retry_count')->default(0);
            $table->text('error_message')->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('synced_at')->nullable();
            $table->unique(['client_mutation_id'], 'uq_pwa_mutation_id');
            $table->index(['tenant_id', 'user_id', 'status'], 'idx_pwa_tenant_user_status');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'pwa_offline_actions');
    }
};
