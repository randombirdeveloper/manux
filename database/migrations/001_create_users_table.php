<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'users', function (Blueprint $table) {
            $table->id();
            $table->string('username', 100)->unique();
            $table->string('email', 255)->unique();
            $table->string('password_hash', 255);
            $table->integer('role_id')->default(2);
            $table->tinyInteger('status')->default(1);
            $table->tinyInteger('is_active')->default(1);
            $table->tinyInteger('demo_user')->default(0);
            $table->string('two_factor_secret', 255)->nullable();
            $table->string('created_at', 19);
            $table->string('updated_at', 19);
            $table->string('deleted_at', 19)->nullable();
            $table->integer('version')->default(1);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'users');
    }
};
