<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'read_positions', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->integer('thread_id');
            $table->string('tenant_id', 64)->default('default');
            $table->integer('last_read_post_id');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['user_id', 'thread_id', 'tenant_id']);
            $table->index(['thread_id']);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'read_positions');
    }
};
