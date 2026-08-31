<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'user_badges', function (Blueprint $table) {
            $table->integer('user_id');
            $table->integer('badge_id');
            $table->string('awarded_at', 19);
            $table->primary(['user_id', 'badge_id']);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'user_badges');
    }
};
