<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 150)->unique();
            $table->text('description')->nullable();
            $table->integer('parent_id')->nullable();
            $table->string('created_at', 19);
            $table->string('updated_at', 19);
            $table->string('deleted_at', 19)->nullable();
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'categories');
    }
};
