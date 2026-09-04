<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'announcements', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 255);
            $table->text('content');
            $table->string('type', 32)->default('info');
            $table->string('target_audience', 64)->default('all');
            $table->integer('is_dismissable')->default(1);
            $table->integer('is_active')->default(1);
            $table->dateTime('start_date')->nullable();
            $table->dateTime('end_date')->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'announcements');
    }
};
