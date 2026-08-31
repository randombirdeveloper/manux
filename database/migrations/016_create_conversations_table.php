<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'conversations', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->integer('creator_id');
            $table->string('created_at', 19);
            $table->string('updated_at', 19);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'conversations');
    }
};
