<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'votes', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->string('votable_type', 50);
            $table->integer('votable_id');
            $table->integer('value');
            $table->string('created_at', 19);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'votes');
    }
};
