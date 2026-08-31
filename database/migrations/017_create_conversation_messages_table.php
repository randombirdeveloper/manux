<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'conversation_messages', function (Blueprint $table) {
            $table->id();
            $table->integer('conversation_id');
            $table->integer('user_id');
            $table->text('content');
            $table->string('created_at', 19);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'conversation_messages');
    }
};
