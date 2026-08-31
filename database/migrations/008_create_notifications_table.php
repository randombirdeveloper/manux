<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'notifications', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->string('type', 100);
            $table->text('data');
            $table->string('read_at', 19)->nullable();
            $table->string('created_at', 19);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'notifications');
    }
};
