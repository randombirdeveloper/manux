<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'activity_items')) {
            $this->createTable($pdo, 'activity_items', function (Blueprint $table): void {
                $table->id();
                $table->string('tenant_id', 64)->default('default');
                $table->integer('user_id');
                $table->string('type', 64);
                $table->integer('subject_id')->nullable();
                $table->string('subject_type', 64)->nullable();
                $table->text('data')->nullable();
                $table->string('visibility', 32)->default('everyone');
                $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
                $table->index(['tenant_id', 'user_id', 'created_at'], 'idx_activity_user_created');
                $table->index(['tenant_id', 'type', 'created_at'], 'idx_activity_type_created');
            });
        }
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'activity_items');
    }
};
