<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'tenant_memberships', function (Blueprint $table): void {
            $table->id();
            $table->integer('tenant_id');
            $table->integer('user_id');
            $table->integer('role_id')->default(1);
            $table->string('status', 30)->default('active');
            $table->dateTime('created_at');
            $table->unique(['tenant_id', 'user_id'], 'uniq_tenant_user');
            $table->index(['user_id'], 'idx_membership_user');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'tenant_memberships');
    }
};
