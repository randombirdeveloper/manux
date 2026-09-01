<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'category_role_access', function (Blueprint $table) {
            $table->id();
            $table->integer('category_id');
            $table->string('role', 50);
            $table->string('created_at', 19);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'category_role_access');
    }
};
