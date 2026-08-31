<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'password_resets', function (Blueprint $table) {
            $table->string('email', 255);
            $table->string('token', 255);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->primary(['email', 'token']);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'password_resets');
    }
};
