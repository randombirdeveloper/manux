<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'reports', function (Blueprint $table) {
            $table->id();
            $table->integer('reporter_id');
            $table->string('target_type', 50);
            $table->integer('target_id');
            $table->text('reason');
            $table->string('status', 20)->default('pending');
            $table->string('created_at', 19);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'reports');
    }
};
