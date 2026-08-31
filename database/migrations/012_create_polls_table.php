<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'polls', function (Blueprint $table) {
            $table->id();
            $table->integer('thread_id');
            $table->string('question', 255);
            $table->tinyInteger('is_multiple_choice')->default(0);
            $table->tinyInteger('is_closed')->default(0);
            $table->string('expires_at', 19)->nullable();
            $table->string('created_at', 19);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'polls');
    }
};
