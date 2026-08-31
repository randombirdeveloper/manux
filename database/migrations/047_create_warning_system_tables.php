<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'warning_reasons', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->integer('points')->default(10);
            $table->integer('duration_days')->default(30);
            $table->tinyInteger('is_active')->default(1);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
        });

        $this->createTable($pdo, 'user_warnings', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->integer('moderator_id');
            $table->integer('reason_id')->nullable();
            $table->text('custom_reason')->nullable();
            $table->integer('points');
            $table->dateTime('expires_at')->nullable();
            $table->string('status', 20)->default('active');
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'user_warnings');
        $this->dropTableIfExists($pdo, 'warning_reasons');
    }
};
