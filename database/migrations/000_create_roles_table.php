<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->text('badge')->nullable();
            $table->string('created_at', 19);
            $table->string('updated_at', 19);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'roles');
    }
};
