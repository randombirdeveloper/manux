<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'posts', function (Blueprint $table) {
            $table->id();
            $table->integer('thread_id');
            $table->integer('user_id');
            $table->text('content');
            $table->tinyInteger('is_solution')->default(0);
            $table->string('created_at', 19);
            $table->string('updated_at', 19);
            $table->string('deleted_at', 19)->nullable();
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'posts');
    }
};
