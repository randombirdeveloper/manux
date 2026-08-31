<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'threads', function (Blueprint $table) {
            $table->id();
            $table->integer('category_id');
            $table->integer('user_id');
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->tinyInteger('is_locked')->default(0);
            $table->tinyInteger('is_pinned')->default(0);
            $table->integer('views')->default(0);
            $table->string('created_at', 19);
            $table->string('updated_at', 19);
            $table->string('deleted_at', 19)->nullable();
            $table->integer('version')->default(1);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'threads');
    }
};
