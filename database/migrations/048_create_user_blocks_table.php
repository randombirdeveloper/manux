<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'user_blocks', function (Blueprint $table) {
            $table->id();
            $table->integer('blocker_id');
            $table->integer('blocked_id');
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['blocker_id', 'blocked_id']);
        });

        $this->createTable($pdo, 'block_role_limits', function (Blueprint $table) {
            $table->integer('role_id')->primary();
            $table->integer('max_blocks')->default(50);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'block_role_limits');
        $this->dropTableIfExists($pdo, 'user_blocks');
    }
};
